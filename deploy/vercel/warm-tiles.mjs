// Asks the deployed app for every stored tile once, so that visitors get them from Vercel's
// cache and not from the database. Run it after every deployment, which starts with an empty
// cache. The list of tiles comes from the local database, whose copy the app serves.
//
//   node deploy/vercel/warm-tiles.mjs https://viagem-umber-alpha.vercel.app
import { execFileSync } from "node:child_process";

const origin = process.argv[2];
if (!origin) {
  throw new Error("Usage: node deploy/vercel/warm-tiles.mjs <origin>");
}

const sql =
  "SELECT version_id || '/' || layer || '/' || z || '/' || x || '/' || y FROM tile JOIN tile_version ON id = version_id WHERE live ORDER BY z";
const tiles = execFileSync(
  "docker",
  ["compose", "exec", "-T", "db", "psql", "-U", "viagem", "-d", "viagem", "-Atc", sql],
  { encoding: "utf8", maxBuffer: 1 << 26 },
)
  .split("\n")
  .map((line) => line.trim())
  .filter(Boolean);

const outcomes = {};
let next = 0;
async function worker() {
  while (next < tiles.length) {
    const tile = tiles[next++];
    let outcome;
    try {
      // What Chrome, Edge and Firefox send, because the cache keeps each encoding on its own.
      const response = await fetch(`${origin}/api/tiles/${tile}`, {
        headers: { "Accept-Encoding": "gzip, deflate, br, zstd" },
      });
      await response.arrayBuffer();
      outcome = `${response.status} ${response.headers.get("x-vercel-cache")}`;
    } catch (error) {
      outcome = error.name;
    }
    outcomes[outcome] = (outcomes[outcome] ?? 0) + 1;
  }
}
// Few at once, so that Vercel does not start a crowd of containers.
await Promise.all(Array.from({ length: 12 }, worker));
console.log(tiles.length, "tiles", outcomes);
