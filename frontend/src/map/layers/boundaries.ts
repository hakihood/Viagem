import type { LngLatBoundsLike, Map as MapLibreMap } from "maplibre-gl";
import type { ClickedFeature, Tap } from "../clickDispatcher";
import { parcelUnderTap } from "../parcelUnderTap";
import { parcels } from "./parcels";
import type { MapLayerModule } from "./types";

/**
 * Below this zoom, the whole district view, a tap zooms to an obec. From it on, to a
 * katastrální území.
 */
const CADASTRAL_AREAS_FROM_ZOOM = 10.5;

/** Above this zoom the parcels are large enough to be tapped themselves. */
export const TAP_TARGETS_UNTIL_ZOOM = 14;

/** A katastrální území that fits the view within this many zoom levels is already in view. */
const ALREADY_IN_VIEW = 0.5;

/** From this zoom on the parcels of the loaded tiles are few enough to look for one. */
const PARCELS_FROM_ZOOM = 12;

const INK = "#3d3830";

/** The extent a tile feature carries, null for a feature without one. */
function boundsOf(feature: ClickedFeature): LngLatBoundsLike | null {
  const { west, south, east, north } = feature.properties;
  if (
    typeof west !== "number" ||
    typeof south !== "number" ||
    typeof east !== "number" ||
    typeof north !== "number"
  ) {
    return null;
  }
  return [
    [west, south],
    [east, north],
  ];
}

/**
 * Zooms the map to the extent that the tiles give every obec and katastrální území, so the
 * whole area fits even when only a part of it was in the tapped tile.
 */
export function zoomToArea(feature: ClickedFeature, map: Pick<MapLibreMap, "fitBounds">): void {
  const bounds = boundsOf(feature);
  if (bounds !== null) map.fitBounds(bounds, { padding: 24 });
}

/**
 * A tap on an area zooms to it. When the area is in view already, as a fitted katastrální
 * území is on a phone, fitting it again would change nothing and no parcel could ever open,
 * so the parcel under the tap opens, or the map zooms in on the tap.
 *
 * @param openUnder opens the parcel under the tap, false when there is none
 */
export function tapArea(
  feature: ClickedFeature,
  map: Pick<MapLibreMap, "fitBounds" | "getZoom" | "easeTo"> & {
    cameraForBounds(
      bounds: LngLatBoundsLike,
      options: { padding: number },
    ): { zoom?: number | undefined } | undefined;
  },
  tap: Tap,
  openUnder: (tap: Tap) => boolean,
): void {
  const bounds = boundsOf(feature);
  if (bounds === null) return;
  const fitted = map.cameraForBounds(bounds, { padding: 24 })?.zoom;
  const zoom = map.getZoom();
  if (fitted === undefined || fitted - zoom >= ALREADY_IN_VIEW) {
    map.fitBounds(bounds, { padding: 24 });
    return;
  }
  if (zoom >= PARCELS_FROM_ZOOM && openUnder(tap)) return;
  map.easeTo({ center: [tap.lng, tap.lat], zoom: zoom + 2 });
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
  onClick: (feature, context, tap) =>
    tapArea(feature, context.map, tap, (at) => {
      const parcel = parcelUnderTap(context.map, at);
      if (parcel === undefined) return false;
      parcels.onClick?.(parcel, context, at);
      return true;
    }),
};
