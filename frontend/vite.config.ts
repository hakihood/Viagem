import tailwindcss from "@tailwindcss/vite";
import react from "@vitejs/plugin-react";
import type { Plugin } from "vite";
import { defineConfig } from "vitest/config";

/**
 * Puts MapLibre in a file of its own and hands its URL to the app as virtual:maplibre-url, so
 * the landing page and the map page can fetch it ahead without running it.
 */
function mapLibreUrl(): Plugin {
  const id = "virtual:maplibre-url";
  let build = false;
  let reference = "";
  return {
    name: "maplibre-url",
    configResolved(config) {
      build = config.command === "build" && config.mode !== "test";
    },
    buildStart() {
      if (build)
        reference = this.emitFile({
          type: "chunk",
          id: "maplibre-gl",
          name: "maplibre-gl",
          preserveSignature: false,
        });
    },
    // Rollup gives the emitted chunk a tiny facade that only imports MapLibre's real file. A
    // preload fetches no imports, so the app gets the real file. The facade's name changes with
    // it, so the hash of the file holding the URL still does.
    generateBundle(_, bundle) {
      if (!build) return;
      const facade = this.getFileName(reference);
      const facadeChunk = bundle[facade];
      if (facadeChunk?.type !== "chunk" || facadeChunk.imports.length !== 1) return;
      const real = facadeChunk.imports[0] ?? facade;
      for (const chunk of Object.values(bundle))
        if (chunk.type === "chunk" && chunk.code.includes(`/${facade}`))
          chunk.code = chunk.code.replaceAll(`/${facade}`, `/${real}`);
    },
    resolveId: (source) => (source === id ? `\0${id}` : null),
    load(loaded) {
      if (loaded !== `\0${id}`) return null;
      return build
        ? `export default import.meta.ROLLUP_FILE_URL_${reference};`
        : "export default null;";
    },
  };
}

export default defineConfig({
  plugins: [react(), tailwindcss(), mapLibreUrl()],
  server: {
    // During `npm run dev` the API and the map data come from the Compose stack, on BASE_URL
    // when its port differs.
    proxy: Object.fromEntries(
      ["/api", "/data"].map((path) => [path, process.env.BASE_URL ?? "http://localhost:8080"]),
    ),
  },
  build: {
    // MapLibre is one large module that only the map route loads.
    chunkSizeWarningLimit: 1200,
  },
  test: {
    include: ["src/**/*.test.ts", "scripts/**/*.test.mjs"],
  },
});
