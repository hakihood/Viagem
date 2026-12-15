import type { ExpressionSpecification, Map as MapLibreMap } from "maplibre-gl";
import { openParcel } from "../../parcels/openParcel";
import { NOTHING_SELECTED, SELECTED_PARCEL_LAYER } from "../../parcels/selection";
import { matchExpression, type ParcelFilter } from "../parcelFilter";
import type { MapLayerModule } from "./types";

/** How much of its colour a parcel keeps when the filter chips leave it out. */
const DIMMED_OPACITY = 0.2;

/** Colours by the code of druh pozemku, see docs/research/overene-zdroje.md. */
const colorByLandType: ExpressionSpecification = [
  "match",
  ["get", "land_type"],
  2, // orná půda
  "#ead9a8",
  3, // chmelnice
  "#c3c76f",
  4, // vinice
  "#b99cc4",
  5, // zahrada
  "#b5d99c",
  6, // ovocný sad
  "#8fc47f",
  7, // trvalý travní porost
  "#d3e6b1",
  10, // lesní pozemek
  "#7ba678",
  11, // vodní plocha
  "#93c3de",
  13, // zastavěná plocha a nádvoří
  "#d99a86",
  14, // ostatní plocha
  "#cdc8be",
  "#ffffff", // a code we do not know yet
];

/**
 * Every parcel, coloured by druh pozemku. The feature id is the RÚIAN id of the parcel,
 * the attributes are land_type, area and number. A click opens the parcel's detail.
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
      paint: { "fill-color": colorByLandType },
    },
    {
      id: "parcels-outline",
      type: "line",
      source: "parcels",
      "source-layer": "parcels",
      minzoom: 13,
      paint: { "line-color": "#6b6459", "line-width": 0.5 },
    },
    {
      id: SELECTED_PARCEL_LAYER,
      type: "line",
      source: "parcels",
      "source-layer": "parcels",
      filter: NOTHING_SELECTED,
      paint: { "line-color": "#1f2933", "line-width": 3 },
    },
  ],
  // Over a photo or another map the colours would hide it. Outlines stay.
  ownBasemapOnly: ["parcels-fill"],
  onClick: (feature, { map, sheet }) => {
    if (typeof feature.id === "number") openParcel(map, sheet, feature.id);
  },
};

/**
 * Highlights the parcels that match the filter chips across the whole map by dimming
 * the rest. The tiles carry druh pozemku and výměra, so no request is needed.
 */
export function applyParcelFilter(map: MapLibreMap, filter: ParcelFilter): void {
  const matches = matchExpression(filter);
  map.setPaintProperty(
    "parcels-fill",
    "fill-opacity",
    matches === null ? 1 : ["case", matches, 1, DIMMED_OPACITY],
  );
}
