/**
 * Compresses the built frontend once, at the best level, so the server sends ready files
 * instead of compressing MapLibre again for every visitor. Each file gets a .br and a .gz
 * next to it, which docker/Caddyfile picks by what the browser accepts.
 *
 * Usage: node scripts/precompress.mjs, after npm run build. The Dockerfile runs it.
 */

import { readdirSync, readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { brotliCompressSync, gzipSync } from "node:zlib";

const DIRECTORY = "dist";

const files = readdirSync(DIRECTORY, { recursive: true, encoding: "utf8" }).filter((file) =>
  /\.(js|css|html|pbf)$/.test(file),
);
for (const file of files) {
  const path = join(DIRECTORY, file);
  const content = readFileSync(path);
  writeFileSync(`${path}.br`, brotliCompressSync(content));
  writeFileSync(`${path}.gz`, gzipSync(content, { level: 9 }));
}
console.log(`Compressed ${files.length} files`);
