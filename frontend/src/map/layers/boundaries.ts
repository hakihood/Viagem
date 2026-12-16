import type { LngLatBoundsLike, Map as MapLibreMap } from "maplibre-gl";
import type { ClickedFeature } from "../clickDispatcher";
import type { MapLayerModule } from "./types";

/**
 * Below this zoom, the whole district view, a tap zooms to an obec. From it on, to a
 * katastrální území.
 */
const CADASTRAL_AREAS_FROM_ZOOM = 10.5;

/** Above this zoom the parcels are large enough to be tapped themselves. */
export const TAP_TARGETS_UNTIL_ZOOM = 14;

const INK = "#3d3830";

/**
 * Zooms the map to the extent that the tiles give every obec and katastrální území, so the
 * whole area fits even when only a part of it was in the tapped tile.
 */
export function zoomToArea(feature: ClickedFeature, map: Pick<MapLibreMap, "fitBounds">): void {
  const { west, south, east, north } = feature.properties;
  if (
    typeof west !== "number" ||
    typeof south !== "number" ||
    typeof east !== "number" ||
    typeof north !== "number"
  ) {
    return;
  }
  const bounds: LngLatBoundsLike = [
    [west, south],
    [east, north],
  ];
  map.fitBounds(bounds, { padding: 24 });
}

/**
 * Boundaries of obce and katastrální území, and invisible areas that take the taps. The
 * names are in the boundaryLabels module, so a tap on a name reaches the area under it.
 * Each feature has the RÚIAN code as its id.
 */
export const boundaries: MapLayerModule = {
  id: "boundaries",
  sources: {
    municipalities: { type: "vector", url: "/api/tiles/municipalities" },
    "cadastral-areas": { type: "vector", url: "/api/tiles/cadastral_areas" },
  },
  layers: [
    {
      id: "municipalities-target",
      type: "fill",
      source: "municipalities",
      "source-layer": "municipalities",
      maxzoom: CADASTRAL_AREAS_FROM_ZOOM,
      filter: ["==", ["geometry-type"], "Polygon"],
      paint: { "fill-color": "rgba(0, 0, 0, 0)" },
    },
    {
      id: "cadastral-areas-target",
      type: "fill",
      source: "cadastral-areas",
      "source-layer": "cadastral_areas",
      minzoom: CADASTRAL_AREAS_FROM_ZOOM,
      maxzoom: TAP_TARGETS_UNTIL_ZOOM,
      filter: ["==", ["geometry-type"], "Polygon"],
      paint: { "fill-color": "rgba(0, 0, 0, 0)" },
    },
    {
      id: "cadastral-areas-line",
      type: "line",
      source: "cadastral-areas",
      "source-layer": "cadastral_areas",
      minzoom: 9,
      filter: ["==", ["geometry-type"], "Polygon"],
      paint: {
        "line-color": INK,
        "line-width": ["interpolate", ["linear"], ["zoom"], 9, 0.5, 14, 1.5],
        "line-opacity": ["interpolate", ["linear"], ["zoom"], 9, 0.3, 12, 0.7],
        "line-dasharray": [3, 2],
      },
    },
    {
      id: "municipalities-line",
      type: "line",
      source: "municipalities",
      "source-layer": "municipalities",
      filter: ["==", ["geometry-type"], "Polygon"],
      paint: {
        "line-color": INK,
        "line-width": ["interpolate", ["linear"], ["zoom"], 8, 0.8, 14, 2.5],
        "line-opacity": 0.8,
      },
    },
  ],
  onClick: (feature, { map }) => zoomToArea(feature, map),
};
