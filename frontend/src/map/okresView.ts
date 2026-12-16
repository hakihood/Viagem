import { basemapBounds } from "./basemapArchive";

/**
 * How far past the imported okres the view may go, in degrees. The basemap reaches 0.15°
 * past it (BasemapExtract on the server), so the view never shows where it ends.
 */
const MARGIN_DEGREES = 0.1;

export interface OkresView {
  /** The whole okres, the first view of the map. */
  bounds: [[number, number], [number, number]];
  /** The view never leaves these. */
  maxBounds: [[number, number], [number, number]];
}

/**
 * The view of the map around the imported okres, from the bounds of a TileJSON (west,
 * south, east, north), or null before the first import, when the TileJSON has no area.
 * The view also never leaves the basemap file, given in the same order, where it is known:
 * past its edge only the plain background is drawn, a strip that looks like an empty page.
 */
export function okresView(
  [west, south, east, north]: readonly number[],
  basemap: readonly number[] | null = null,
): OkresView | null {
  if (west === undefined || south === undefined || east === undefined || north === undefined) {
    return null;
  }
  if (west >= east || south >= north) return null;
  return {
    bounds: [
      [west, south],
      [east, north],
    ],
    maxBounds: [
      [
        within(west - MARGIN_DEGREES, basemap?.[0], Math.max),
        within(south - MARGIN_DEGREES, basemap?.[1], Math.max),
      ],
      [
        within(east + MARGIN_DEGREES, basemap?.[2], Math.min),
        within(north + MARGIN_DEGREES, basemap?.[3], Math.min),
      ],
    ],
  };
}

/** The edge of the view, pulled in to the edge of the basemap when that is closer. */
function within(
  edge: number,
  basemapEdge: number | undefined,
  closer: (a: number, b: number) => number,
): number {
  return basemapEdge === undefined ? edge : closer(edge, basemapEdge);
}

/** The TileJSON of the obce, whose bounds are those of the imported okres. */
const OKRES_TILE_JSON = "/api/tiles/municipalities";

let pending: Promise<OkresView | null> | undefined;

/** Asks for the view once and shares the answer, so the map can start the request early. */
export function fetchOkresView(): Promise<OkresView | null> {
  pending ??= fetchView();
  return pending;
}

async function fetchView(): Promise<OkresView | null> {
  // Both are asked for at once, the header of the basemap file is read by the map anyway.
  const basemap = basemapBounds();
  return fetch(OKRES_TILE_JSON)
    .then(async (response): Promise<unknown> => (response.ok ? response.json() : null))
    .then(async (tileJson) => {
      const bounds: unknown =
        typeof tileJson === "object" && tileJson !== null && "bounds" in tileJson
          ? tileJson.bounds
          : null;
      return Array.isArray(bounds) && bounds.every((value) => typeof value === "number")
        ? okresView(bounds, await basemap)
        : null;
    })
    .catch(() => null);
}
