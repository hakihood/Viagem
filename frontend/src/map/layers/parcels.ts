import type { ExpressionSpecification, FilterSpecification, Map as MapLibreMap } from "maplibre-gl";
import { NOTHING_SELECTED, SELECTED_PARCEL_LAYER } from "../../parcels/selection";
import { LAND_TYPES, UNKNOWN_LAND_TYPE_COLOR } from "../landTypes";
import { matchExpression, type ParcelFilter } from "../parcelFilter";
import { REGULAR } from "./fonts";
import type { MapLayerModule } from "./types";

/** The layers that mark the parcels of a nabídka k prodeji. */
const OFFER_FILL_LAYER = "parcels-offer";
const OFFER_OUTLINE_LAYER = "parcels-offer-outline";
const OFFER_COLOUR = "#1d4ed8";

/** Outlines blocks of contiguous farmland the admin found, by the feature state "block". */
const BLOCK_LAYER = "parcels-block";
const BLOCK_COLOUR = "#b45309";

/** Leaves out the points of close tiles, which only carry the parcel numbers. */
const SHAPES: FilterSpecification = ["!=", ["geometry-type"], "Point"];

/** The light grey of a parcel the filter leaves out, so matching parcels keep their colours. */
const DIMMED_COLOUR = "#e2e2e2";

const [first, ...others] = LAND_TYPES;
export const colorByLandType: ExpressionSpecification = [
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
 * The feature id is the RÚIAN id of the parcel. Every tile carries land_type and area,
 * close tiles (zoom 15 and more) also the number and a label point for every parcel.
 *
 * MapLibre prepares every parcel a layer's filter lets through, seen or not, and that decides
 * how fast the map shows up. So a layer that marks some parcels starts with NOTHING_SELECTED
 * and gets a filter with their ids. Never hide parcels by opacity or feature state instead.
 *
 * A click opens the parcel's detail, or in the selection mode of a nabídka k prodeji
 * selects the parcel.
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
      filter: SHAPES,
      // Without antialiasing the hairlines between thousands of tiny parcels do not shimmer.
      paint: { "fill-color": colorByLandType, "fill-antialias": false },
    },
    {
      id: "parcels-outline",
      type: "line",
      source: "parcels",
      "source-layer": "parcels",
      minzoom: 13,
      filter: SHAPES,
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
    {
      id: OFFER_FILL_LAYER,
      type: "fill",
      source: "parcels",
      "source-layer": "parcels",
      filter: NOTHING_SELECTED,
      paint: { "fill-color": OFFER_COLOUR, "fill-opacity": 0.45 },
    },
    {
      id: OFFER_OUTLINE_LAYER,
      type: "line",
      source: "parcels",
      "source-layer": "parcels",
      filter: NOTHING_SELECTED,
      paint: { "line-color": OFFER_COLOUR, "line-width": 2 },
    },
    {
      id: BLOCK_LAYER,
      type: "line",
      source: "parcels",
      "source-layer": "parcels",
      filter: NOTHING_SELECTED,
      paint: { "line-color": BLOCK_COLOUR, "line-width": 2 },
    },
    {
      id: SELECTED_PARCEL_LAYER,
      type: "line",
      source: "parcels",
      "source-layer": "parcels",
      filter: NOTHING_SELECTED,
      paint: { "line-color": "#dc2626", "line-width": 4 },
    },
  ],
  // Over a photo or another map the colours would hide it. Outlines stay.
  ownBasemapOnly: ["parcels-fill"],
  onClick: (feature, { chooser }) => {
    if (typeof feature.id !== "number") return;
    const { number, area } = feature.properties;
    chooser.choose(
      {
        id: feature.id,
        number: typeof number === "string" ? number : null,
        ...(typeof area === "number" ? { area } : {}),
      },
      "map",
    );
  },
};

/**
 * Marks the parcels of a nabídka k prodeji on the map: those being selected, or
 * those of an offer the admin opened. An empty list marks none.
 */
export function showOfferParcels(map: MapLibreMap, ids: readonly number[]): void {
  if (map.getLayer(OFFER_FILL_LAYER) === undefined) return;
  const filter: FilterSpecification =
    ids.length === 0 ? NOTHING_SELECTED : ["in", ["id"], ["literal", [...ids]]];
  map.setFilter(OFFER_FILL_LAYER, filter);
  map.setFilter(OFFER_OUTLINE_LAYER, filter);
}

/**
 * Outlines the parcels of the blocks of contiguous farmland. An empty list outlines none.
 * There can be thousands of them, and "match" looks an id up at once where "in" would go
 * through the whole list for every parcel.
 */
export function showBlocks(map: Pick<MapLibreMap, "setFilter">, ids: readonly number[]): void {
  map.setFilter(
    BLOCK_LAYER,
    ids.length === 0 ? NOTHING_SELECTED : ["match", ["id"], [...ids], true, false],
  );
}

/**
 * Highlights the parcels that match the filter chips across the whole map by dimming
 * the rest. The tiles carry druh pozemku and výměra, so no request is needed. The admin
 * filters add a condition over the feature state of the admin attributes.
 */
export function applyParcelFilter(
  map: MapLibreMap,
  filter: ParcelFilter,
  adminMatch: ExpressionSpecification | null = null,
): void {
  const match = parcelMatch(filter, adminMatch);
  map.setPaintProperty(
    "parcels-fill",
    "fill-color",
    match === null ? colorByLandType : ["case", match, colorByLandType, DIMMED_COLOUR],
  );
}

/** True for the parcels that pass both the filter chips and the admin filters, null for all. */
export function parcelMatch(
  filter: ParcelFilter,
  adminMatch: ExpressionSpecification | null,
): ExpressionSpecification | null {
  const conditions = [matchExpression(filter), adminMatch].filter(
    (condition): condition is ExpressionSpecification => condition !== null,
  );
  return conditions.length === 0 ? null : ["all", ...conditions];
}

/** The feature of a parcel in the parcel tiles, for its feature state. */
export function parcelFeature(id: number): { source: string; sourceLayer: string; id: number } {
  return { source: "parcels", sourceLayer: "parcels", id };
}
