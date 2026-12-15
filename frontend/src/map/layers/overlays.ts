import type { MapLayerModule } from "./types";

/**
 * Díly půdních bloků from LPIS. The tiles carry the kultura code ("culture") and the code
 * of the díl ("block"), never the uživatel půdy.
 */
export const lpis: MapLayerModule = {
  id: "lpis",
  sources: { lpis: { type: "vector", url: "/api/tiles/lpis" } },
  layers: [
    {
      id: "lpis-fill",
      type: "fill",
      source: "lpis",
      "source-layer": "lpis",
      paint: { "fill-color": "#c8a400", "fill-opacity": 0.15 },
    },
    {
      id: "lpis-outline",
      type: "line",
      source: "lpis",
      "source-layer": "lpis",
      paint: { "line-color": "#9a7d00", "line-width": 1.5 },
    },
  ],
  info: { group: "overlay", label: "LPIS", dataSources: ["lpis"], visibleByDefault: false },
};

/** Záplavová území Q100. Pieces of one zone meet inside it, so the zone has no outline. */
export const floodZones: MapLayerModule = {
  id: "flood-zones",
  sources: { flood_zones: { type: "vector", url: "/api/tiles/flood_zones" } },
  layers: [
    {
      id: "flood-zones-fill",
      type: "fill",
      source: "flood_zones",
      "source-layer": "flood_zones",
      paint: { "fill-color": "#2f7fd1", "fill-opacity": 0.35, "fill-antialias": false },
    },
  ],
  info: {
    group: "overlay",
    label: "Záplavová území Q100",
    dataSources: ["q100"],
    visibleByDefault: false,
  },
};

/** Zvláště chráněná území and Natura 2000 sites. */
export const protectedAreas: MapLayerModule = {
  id: "protected-areas",
  sources: { protected_areas: { type: "vector", url: "/api/tiles/protected_areas" } },
  layers: [
    {
      id: "protected-areas-fill",
      type: "fill",
      source: "protected_areas",
      "source-layer": "protected_areas",
      paint: { "fill-color": "#2e8b3d", "fill-opacity": 0.15 },
    },
    {
      id: "protected-areas-outline",
      type: "line",
      source: "protected_areas",
      "source-layer": "protected_areas",
      paint: { "line-color": "#1f6b2c", "line-width": 2, "line-dasharray": [3, 2] },
    },
  ],
  info: {
    group: "overlay",
    label: "Chráněná území",
    dataSources: ["protectedAreas"],
    visibleByDefault: false,
  },
};
