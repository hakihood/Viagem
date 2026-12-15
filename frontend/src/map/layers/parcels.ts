import type { ExpressionSpecification } from "maplibre-gl";
import type { MapLayerModule } from "./types";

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
 * the attributes are land_type, area and number.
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
  ],
};
