/**
 * Measures the performance targets of the app on a running Compose stack and prints them:
 *
 * - Lighthouse performance score and LCP on the mobile profile, for the landing page and the map
 * - the size of the built JavaScript
 * - the largest compressed tile of every layer
 * - the time the PHP worker takes to serve a tile, from its Server-Timing header
 *
 * Usage: npm run perf, with the stack running on BASE_URL (http://localhost:8080 by default)
 * and data loaded: the fixture (npm run e2e:data), or the full okres with its overlays. With
 * --json it prints JSON instead of a table.
 */

import { execFileSync } from "node:child_process";
import { readdirSync, readFileSync, rmSync, statSync } from "node:fs";
import { request } from "node:http";
import { join } from "node:path";
import { brotliCompressSync } from "node:zlib";

const BASE_URL = process.env.BASE_URL ?? "http://localhost:8080";
const PAGES = ["/", "/mapa"];
const MAP_LAYERS_DIRECTORY = "src/map/layers";
const LIGHTHOUSE_DIRECTORY = ".lighthouseci";

/** The targets of the spec (issue #1), for the table. */
const TARGETS = {
  lighthouse: 95,
  lcpMs: 1000,
  tileBytes: 200_000,
  tileP95Ms: 5,
};

/** @param {boolean} ok */
function met(ok) {
  return ok ? "met" : "NOT met";
}

/** @param {number[]} values @param {number} share */
function percentile(values, share) {
  const sorted = values.toSorted((a, b) => a - b);
  return sorted[Math.min(sorted.length - 1, Math.ceil(share * sorted.length) - 1)] ?? 0;
}

/** Every tile layer the map loads, read from its layer modules, so a new one is never missed. */
function tileLayers() {
  const names = readdirSync(MAP_LAYERS_DIRECTORY).flatMap((file) =>
    [
      ...readFileSync(join(MAP_LAYERS_DIRECTORY, file), "utf8").matchAll(/"\/api\/tiles\/(\w+)"/g),
    ].map(([, name]) => name),
  );
  return [...new Set(names)];
}

/** Use the same npm that launched this script. Windows npm.cmd cannot run via execFileSync. */
function runNpm(...args) {
  execFileSync(process.execPath, [process.env.npm_execpath, ...args], {
    stdio: ["ignore", "ignore", "inherit"],
  });
}

/** Builds the frontend and sums its JavaScript, as it is and compressed with brotli. */
function bundleSize() {
  runNpm("run", "build");
  const directory = "dist/assets";
  let bytes = 0;
  let brotli = 0;
  for (const name of readdirSync(directory).filter((file) => file.endsWith(".js"))) {
    const path = join(directory, name);
    bytes += statSync(path).size;
    brotli += brotliCompressSync(readFileSync(path)).length;
  }
  return { bytes, brotli };
}

/** Runs Lighthouse once per page with its default, the mobile profile. */
function lighthouse() {
  rmSync(LIGHTHOUSE_DIRECTORY, { recursive: true, force: true });
  runNpm(
    "exec",
    "--",
    "lhci",
    "collect",
    ...PAGES.map((page) => `--url=${BASE_URL}${page}`),
    "--numberOfRuns=1",
    "--settings.chromeFlags=--headless=new --no-sandbox",
  );
  return readdirSync(LIGHTHOUSE_DIRECTORY)
    .filter((file) => file.startsWith("lhr-") && file.endsWith(".json"))
    .map((file) => JSON.parse(readFileSync(join(LIGHTHOUSE_DIRECTORY, file), "utf8")))
    .map((report) => ({
      page: new URL(report.finalDisplayedUrl).pathname,
      score: Math.round(report.categories.performance.score * 100),
      lcpMs: Math.round(report.audits["largest-contentful-paint"].numericValue),
    }))
    .toSorted((a, b) => a.page.localeCompare(b.page));
}

/**
 * Fetches one URL without decompressing it, so the size is what travels over the network.
 * @param {string} path
 * @returns {Promise<{ status: number, headers: import("node:http").IncomingHttpHeaders, body: Buffer }>}
 */
function get(path) {
  return new Promise((resolve, reject) => {
    request(new URL(path, BASE_URL), { headers: { "Accept-Encoding": "br" } }, (response) => {
      const chunks = [];
      response.on("data", (chunk) => chunks.push(chunk));
      response.on("end", () =>
        resolve({
          status: response.statusCode ?? 0,
          headers: response.headers,
          body: Buffer.concat(chunks),
        }),
      );
      response.on("error", reject);
    })
      .on("error", reject)
      .end();
  });
}

/**
 * The tiles of one zoom over the bounds of a TileJSON, with the formula on
 * https://wiki.openstreetmap.org/wiki/Slippy_map_tilenames
 * @param {number[]} bounds @param {number} z
 */
function tilesCovering([west, south, east, north], z) {
  const column = (longitude) => Math.floor(((longitude + 180) / 360) * 2 ** z);
  const row = (latitude) => {
    const radians = (latitude * Math.PI) / 180;
    return Math.floor(
      ((1 - Math.log(Math.tan(radians) + 1 / Math.cos(radians)) / Math.PI) / 2) * 2 ** z,
    );
  };
  const tiles = [];
  for (let x = column(west); x <= column(east); x++) {
    for (let y = row(north); y <= row(south); y++) tiles.push({ z, x, y });
  }
  return tiles;
}

/** Fetches every tile of every layer once and measures its size and the worker's time. */
async function measureTiles() {
  const layers = [];
  const times = [];
  for (const layer of tileLayers()) {
    // One request at a time, so the worker's time is not the time it waits for others.
    // oxlint-disable-next-line no-await-in-loop
    const tileJson = JSON.parse((await get(`/api/tiles/${layer}`)).body.toString());
    let largest = { bytes: 0, tile: "" };
    let count = 0;
    for (let z = tileJson.minzoom; z <= tileJson.maxzoom; z++) {
      for (const { x, y } of tilesCovering(tileJson.bounds, z)) {
        const path = tileJson.tiles[0].replace("{z}", z).replace("{x}", x).replace("{y}", y);
        // oxlint-disable-next-line no-await-in-loop
        const response = await get(path);
        const timing = /dur=([\d.]+)/.exec(String(response.headers["server-timing"]))?.[1];
        if (timing !== undefined) times.push(Number(timing));
        if (response.status !== 200) continue;
        count++;
        if (response.body.length > largest.bytes) {
          largest = { bytes: response.body.length, tile: `${z}/${x}/${y}` };
        }
      }
    }
    layers.push({ layer, tiles: count, largestBytes: largest.bytes, largestTile: largest.tile });
  }
  return {
    layers,
    serverMs: {
      p50: percentile(times, 0.5),
      p95: percentile(times, 0.95),
      max: Math.max(...times),
    },
  };
}

const report = {
  baseUrl: BASE_URL,
  lighthouse: lighthouse(),
  bundle: bundleSize(),
  tiles: await measureTiles(),
};

if (process.argv.includes("--json")) {
  console.log(JSON.stringify(report, null, 2));
} else {
  const rows = [
    ...report.lighthouse.flatMap(({ page, score, lcpMs }) => [
      [
        `Lighthouse mobile ${page}`,
        `>= ${TARGETS.lighthouse}`,
        String(score),
        met(score >= TARGETS.lighthouse),
      ],
      [`LCP mobile ${page}`, `< ${TARGETS.lcpMs} ms`, `${lcpMs} ms`, met(lcpMs < TARGETS.lcpMs)],
    ]),
    [
      "JS bundle",
      "",
      `${(report.bundle.bytes / 1000).toFixed(0)} kB, brotli ${(report.bundle.brotli / 1000).toFixed(0)} kB`,
      "",
    ],
    ...report.tiles.layers.map(({ layer, tiles: count, largestBytes, largestTile }) => [
      `Largest tile ${layer}`,
      `< ${TARGETS.tileBytes / 1000} kB`,
      `${(largestBytes / 1000).toFixed(1)} kB (${largestTile}, ${count} tiles)`,
      met(largestBytes < TARGETS.tileBytes),
    ]),
    [
      "Tile server time p95",
      `< ${TARGETS.tileP95Ms} ms`,
      `${report.tiles.serverMs.p95} ms (p50 ${report.tiles.serverMs.p50}, max ${report.tiles.serverMs.max})`,
      met(report.tiles.serverMs.p95 < TARGETS.tileP95Ms),
    ],
  ];
  console.log(`Performance of ${BASE_URL}\n`);
  console.log("| Metric | Target | Measured | |\n|---|---|---|---|");
  for (const row of rows) console.log(`| ${row.join(" | ")} |`);
}
