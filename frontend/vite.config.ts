import tailwindcss from "@tailwindcss/vite";
import react from "@vitejs/plugin-react";
import { defineConfig } from "vitest/config";

export default defineConfig({
  plugins: [react(), tailwindcss()],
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
