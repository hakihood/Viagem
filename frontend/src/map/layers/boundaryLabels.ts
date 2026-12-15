import type { SymbolLayerSpecification } from "maplibre-gl";
import { MEDIUM, REGULAR } from "./fonts";
import type { MapLayerModule } from "./types";

const halo = { "text-color": "#2b2721", "text-halo-color": "#ffffff", "text-halo-width": 1.5 };

function label(
  id: string,
  source: { source: string; "source-layer": string },
  zooms: { minzoom: number; maxzoom: number },
  layout: SymbolLayerSpecification["layout"],
): SymbolLayerSpecification {
  return {
    id,
    type: "symbol",
    ...source,
    ...zooms,
    filter: ["==", ["geometry-type"], "Point"],
    layout: { "text-field": ["get", "name"], "text-max-width": 8, ...layout },
    paint: halo,
  };
}

/**
 * Names of obce and katastrální území at the points RÚIAN gives them. The sources come
 * from the boundaries module. Obce come last, so
 * MapLibre places them first and a katastrální území of the same name gives way.
 */
export const boundaryLabels: MapLayerModule = {
  id: "boundary-labels",
  sources: {},
  layers: [
    label(
      "cadastral-areas-label",
      { source: "cadastral-areas", "source-layer": "cadastral_areas" },
      { minzoom: 9, maxzoom: 16 },
      {
        "text-font": REGULAR,
        "text-size": ["interpolate", ["linear"], ["zoom"], 9, 10, 14, 14],
      },
    ),
    label(
      "municipalities-label",
      { source: "municipalities", "source-layer": "municipalities" },
      { minzoom: 0, maxzoom: 13 },
      {
        "text-font": MEDIUM,
        "text-size": ["interpolate", ["linear"], ["zoom"], 8, 11, 12, 16],
      },
    ),
  ],
};
