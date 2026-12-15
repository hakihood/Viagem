import type { ExpressionSpecification } from "maplibre-gl";
import { LAND_TYPES, UNKNOWN_LAND_TYPE_COLOR } from "../landTypes";
import { REGULAR } from "./fonts";
import type { MapLayerModule } from "./types";

const [first, ...others] = LAND_TYPES;
const colorByLandType: ExpressionSpecification = [
  "match",
  ["get", "land_type"],
  first.code,
  first.color,
  ...others.flatMap(({ code, color }) => [code, color]),
  UNKNOWN_LAND_TYPE_COLOR,
];

/**
 * Every parcel, coloured by druh pozemku, at every zoom. From afar the parcels are a calm
 * mosaic of colours, closer in their outlines fade in, and close up they show their numbers.
 * The feature id is the RÚIAN id of the parcel. Far tiles carry only land_type, close tiles
 * (zoom 15 and more) also area and number, and a label point for every parcel.
 */
export const parcels: MapLayerModule = {
  id: "parcels",
  // TileJSON, so the zooms, the bounds and the current data version come from the server.
  sources: { parcels: { type: "vector", url: "/api/tiles/parcels" } },
  layers: [
    {
      id: "parcels-fill",
      type: "fill",
      source: "parcels",
      "source-layer": "parcels",
      // Without antialiasing the hairlines between thousands of tiny parcels do not shimmer.
      paint: { "fill-color": colorByLandType, "fill-antialias": false },
    },
    {
      id: "parcels-outline",
      type: "line",
      source: "parcels",
      "source-layer": "parcels",
      minzoom: 13,
      paint: {
        "line-color": "#6b6459",
        "line-width": ["interpolate", ["linear"], ["zoom"], 13, 0.3, 17, 1],
        "line-opacity": ["interpolate", ["linear"], ["zoom"], 13, 0, 15, 1],
      },
    },
    {
      id: "parcels-number",
      type: "symbol",
      source: "parcels",
      "source-layer": "parcels",
      minzoom: 16,
      // One point per parcel at its definition point, so the number is not repeated per tile.
      filter: ["==", ["geometry-type"], "Point"],
      layout: {
        "text-field": ["get", "number"],
        "text-font": REGULAR,
        "text-size": ["interpolate", ["linear"], ["zoom"], 16, 10, 19, 14],
        "text-padding": 1,
      },
      paint: { "text-color": "#3d3830", "text-halo-color": "#ffffff", "text-halo-width": 1 },
    },
  ],
};
