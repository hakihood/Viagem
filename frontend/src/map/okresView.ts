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
 */
export function okresView([west, south, east, north]: readonly number[]): OkresView | null {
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
      [west - MARGIN_DEGREES, south - MARGIN_DEGREES],
      [east + MARGIN_DEGREES, north + MARGIN_DEGREES],
    ],
  };
}

/** The TileJSON of the obce, whose bounds are those of the imported okres. */
const OKRES_TILE_JSON = "/api/tiles/municipalities";

let pending: Promise<OkresView | null> | undefined;

/** Asks for the view once and shares the answer, so the map can start the request early. */
export function fetchOkresView(): Promise<OkresView | null> {
  pending ??= fetch(OKRES_TILE_JSON)
    .then(async (response): Promise<unknown> => (response.ok ? response.json() : null))
    .then((tileJson) => {
      const bounds: unknown =
        typeof tileJson === "object" && tileJson !== null && "bounds" in tileJson
          ? tileJson.bounds
          : null;
      return Array.isArray(bounds) && bounds.every((value) => typeof value === "number")
        ? okresView(bounds)
        : null;
    })
    .catch(() => null);
  return pending;
}
