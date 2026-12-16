/**
 * Walks through the app like a visitor and like the admin, in the installed Google Chrome with
 * its GPU. Takes a desktop and a mobile screenshot of every step and runs Lighthouse with its
 * desktop profile. The mobile profile is part of scripts/perf.mjs.
 *
 * Usage: node scripts/walkthrough/run.mjs --out=<directory>, with the stack on BASE_URL in demo
 * mode and without a cadastre API key. Writes <directory>/<step>-<screen>.png and
 * <directory>/walkthrough.json.
 *
 * The cadastre API is never asked: the run stops as soon as the stack answers a cadastre lookup
 * with anything but "notConfigured", before the answer reaches the page.
 */

import { chromium, devices } from "@playwright/test";
import { execFileSync } from "node:child_process";
import { mkdirSync, readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";

const BASE_URL = process.env.BASE_URL ?? "http://localhost:8080";
const OUT = process.argv.find((value) => value.startsWith("--out="))?.slice("--out=".length);
if (OUT === undefined) throw new Error("Usage: run.mjs --out=<directory>");

/** 1726/2 in KÚ Jičín, a parcel of the fixture that lies in a chráněné území. */
const PARCEL = 1_762_046_604;
/** 1042/16 in KÚ Jičín, an ovocný sad with three bonitované díly in the fixture. */
const ORCHARD = 1_761_072_604;

/**
 * Seven fields north of Jičín in the fixture and a lasso around them, as in e2e/campaign.spec.ts.
 * On the full okres the lasso takes the same fields.
 */
const FIELDS = {
  centre: [15.389, 50.44565],
  zoom: 16,
  lasso: [
    [15.3885, 50.444],
    [15.3895, 50.444],
    [15.3895, 50.4473],
    [15.3885, 50.4473],
  ],
};

/** @param {number} latitude */
function mercator(latitude) {
  return Math.log(Math.tan(Math.PI / 4 + (latitude * Math.PI) / 360)) / (2 * Math.PI);
}

/** Where a place of FIELDS is on the screen, in web mercator with tiles of 512 px as MapLibre has it. */
function onScreen(page, [longitude, latitude]) {
  const { width, height } = page.viewportSize();
  const world = 512 * 2 ** FIELDS.zoom;
  return {
    x: width / 2 + ((longitude - FIELDS.centre[0]) / 360) * world,
    y: height / 2 - (mercator(latitude) - mercator(FIELDS.centre[1])) * world,
  };
}

const SCREENS = {
  desktop: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1 },
  mobile: devices["Pixel 7"],
};

/** Waits until the map has its tiles and stands still. */
async function mapSettled(page) {
  await page.locator(".maplibregl-canvas").waitFor();
  await page.waitForLoadState("networkidle");
  await page.waitForTimeout(500);
}

/**
 * The steps, in order, each with a name for its screenshots and what it shows. A step runs on
 * the page the previous one left. Add a step for every new screen of a pull request.
 */
const PUBLIC_STEPS = [
  {
    name: "landing",
    caption: "Landing page",
    run: (page) => page.goto("/"),
  },
  {
    name: "map",
    caption: "The map of the okres",
    run: async (page) => {
      await page.goto("/mapa");
      await mapSettled(page);
    },
  },
  {
    name: "search",
    caption: "Search suggestions",
    run: async (page) => {
      await page.getByRole("searchbox", { name: "Hledat parcelu, obec nebo adresu" }).fill("1726");
      await page.getByRole("list", { name: "Návrhy" }).waitFor();
    },
  },
  {
    name: "parcel",
    caption: "Detail of a parcel",
    run: async (page) => {
      await page.goto(`/mapa?parcela=${PARCEL}`);
      await page
        .getByRole("article", { name: "Detail parcely" })
        .getByRole("heading")
        .first()
        .waitFor();
      await mapSettled(page);
    },
  },
  {
    name: "layers",
    caption: "Layers panel",
    run: async (page) => {
      await page.getByRole("button", { name: "Vrstvy" }).click();
      await page.getByRole("checkbox", { name: "LPIS" }).check();
      await mapSettled(page);
    },
  },
  {
    name: "offer",
    caption: "Offering parcels for sale",
    run: async (page) => {
      await page.goto("/mapa");
      await page.getByRole("button", { name: "Nabídnout k prodeji" }).click();
      await page.getByRole("article", { name: "Nabídka k prodeji" }).waitFor();
    },
  },
  {
    name: "sources",
    caption: "Data sources",
    run: (page) => page.goto("/zdroje-dat"),
  },
];

const ADMIN_STEPS = [
  {
    name: "admin-login",
    caption: "Admin login in demo mode",
    run: (page) => page.goto("/admin"),
  },
  {
    name: "admin-offers",
    caption: "Offers for the admin",
    run: async (page) => {
      await page.getByRole("textbox", { name: "Jméno" }).fill("admin");
      await page.getByLabel("Heslo").fill("admin");
      await page.getByRole("button", { name: "Přihlásit" }).click();
      await page.getByRole("heading", { name: "Nabídky k prodeji" }).waitFor();
    },
  },
  {
    name: "admin-parcel",
    caption: "Price and třída ochrany of a parcel for the admin",
    run: async (page) => {
      await page.goto(`/mapa?parcela=${ORCHARD}`);
      await page.getByRole("region", { name: "Pro admina" }).waitFor();
      await mapSettled(page);
    },
  },
  {
    name: "admin-tools",
    caption: "Admin filters and blocks",
    run: async (page) => {
      await page.getByRole("button", { name: "Admin", exact: true }).click();
      await page.getByRole("region", { name: "Nástroje admina" }).waitFor();
    },
  },
  {
    name: "admin-selection",
    caption: "Parcels selected with the lasso",
    run: async (page) => {
      await page.goto(`/mapa#${FIELDS.zoom}/${FIELDS.centre[1]}/${FIELDS.centre[0]}`);
      await mapSettled(page);
      await page.getByRole("button", { name: "Vybrat parcely" }).click();
      const panel = page.getByRole("article", { name: "Výběr parcel" });
      await panel.getByRole("button", { name: "Laso" }).click();
      await page.getByTestId("lasso").waitFor();
      const [start, ...rest] = FIELDS.lasso.map((point) => onScreen(page, point));
      await page.mouse.move(start.x, start.y);
      await page.mouse.down();
      for (const { x, y } of rest) {
        // oxlint-disable-next-line no-await-in-loop -- one stroke
        await page.mouse.move(x, y, { steps: 10 });
      }
      await page.mouse.up();
      await panel.getByRole("heading", { name: /^Vybráno \d+ parcel/ }).waitFor();
      await mapSettled(page);
    },
  },
  {
    name: "admin-campaign",
    caption: "A kampaň made of the selection",
    run: async (page) => {
      await page.getByRole("button", { name: "Vytvořit kampaň" }).click();
      await page.waitForURL(/\/admin\/kampane\/\d+$/);
      await page.getByTestId("message").waitFor();
    },
  },
  {
    name: "admin-acquisition",
    caption: "Parcels coloured by stav výkupu",
    run: async (page) => {
      await page.goto(`/mapa#${FIELDS.zoom}/${FIELDS.centre[1]}/${FIELDS.centre[0]}`);
      await page.getByRole("button", { name: "Admin", exact: true }).click();
      await page.getByRole("checkbox", { name: "Barvit podle stavu výkupu" }).check();
      await mapSettled(page);
    },
  },
];

/** Lets a cadastre lookup through only when the stack has no key, and so asks nobody. */
async function guardCadastre(context, stop) {
  await context.route("**/api/admin/parcels/*/cadastre", async (route) => {
    const response = await route.fetch();
    const { status } = await response.json();
    if (status !== "notConfigured") {
      await route.abort();
      stop(
        new Error(
          `The stack has a cadastre API key (lookup ${status}). Start it with CADASTRE_API_KEY= so no cadastre data is captured.`,
        ),
      );
      return;
    }
    await route.fulfill({ response });
  });
}

async function walk(browser, screen, steps, stop) {
  const context = await browser.newContext({ ...SCREENS[screen], baseURL: BASE_URL });
  await guardCadastre(context, stop);
  const page = await context.newPage();
  const shots = [];
  for (const step of steps) {
    // oxlint-disable-next-line no-await-in-loop -- the steps build on each other
    await step.run(page);
    const file = `${step.name}-${screen}.png`;
    // oxlint-disable-next-line no-await-in-loop
    await page.screenshot({ path: join(OUT, file) });
    shots.push({ step: step.name, caption: step.caption, screen, file });
  }
  const renderer = await page.evaluate(() => {
    const gl = document.createElement("canvas").getContext("webgl2");
    const info = gl?.getExtension("WEBGL_debug_renderer_info");
    return info ? gl.getParameter(info.UNMASKED_RENDERER_WEBGL) : "none";
  });
  await context.close();
  return { shots, renderer };
}

/** Lighthouse with its desktop profile, the same pages as scripts/perf.mjs measures on mobile. */
function lighthouseDesktop() {
  return ["/", "/mapa"].map((path) => {
    const output = join(OUT, `lighthouse-desktop${path.replaceAll("/", "-")}.json`);
    execFileSync(
      "npx",
      [
        "lighthouse",
        `${BASE_URL}${path}`,
        "--preset=desktop",
        "--only-categories=performance",
        "--output=json",
        `--output-path=${output}`,
        "--quiet",
        "--chrome-flags=--headless=new --no-sandbox",
      ],
      { stdio: "ignore" },
    );
    const report = JSON.parse(readFileSync(output, "utf8"));
    return {
      page: path,
      score: Math.round(report.categories.performance.score * 100),
      lcpMs: Math.round(report.audits["largest-contentful-paint"].numericValue),
    };
  });
}

mkdirSync(OUT, { recursive: true });
const browser = await chromium.launch({
  channel: "chrome",
  args: ["--enable-gpu", "--use-angle=metal", "--ignore-gpu-blocklist"],
});
let stopped = null;
const stop = (error) => {
  stopped ??= error;
};
const screenshots = [];
let renderer = "";
try {
  for (const screen of Object.keys(SCREENS)) {
    for (const steps of [PUBLIC_STEPS, ADMIN_STEPS]) {
      // oxlint-disable-next-line no-await-in-loop -- one browser context at a time
      const walked = await walk(browser, screen, steps, stop);
      if (stopped) throw stopped;
      screenshots.push(...walked.shots);
      renderer = walked.renderer;
    }
  }
} finally {
  await browser.close();
}
if (/swiftshader|llvmpipe|none/i.test(renderer)) {
  throw new Error(`Chrome drew without a GPU: ${renderer}`);
}

const result = { baseUrl: BASE_URL, renderer, screenshots, lighthouseDesktop: lighthouseDesktop() };
writeFileSync(join(OUT, "walkthrough.json"), `${JSON.stringify(result, null, 2)}\n`);
console.log(`${screenshots.length} screenshots and desktop Lighthouse in ${OUT}`);
