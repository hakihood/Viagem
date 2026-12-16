/**
 * The single place where map clicks are routed. Each map layer that reacts to
 * clicks registers one handler under its layer id. A click goes to the handler of
 * the topmost clicked layer that has one, so overlapping layers never both react.
 */

import type { PointLike } from "maplibre-gl";

export interface ClickedFeature {
  /** The feature id from the tile, for parcels their RÚIAN id. */
  id?: number | string | undefined;
  layer: { id: string };
  properties: Record<string, unknown>;
}

/** Where a tap was, in degrees. */
export interface Tap {
  lng: number;
  lat: number;
}

interface ClickEvent {
  point: PointLike;
  lngLat: Tap;
}

/** The part of maplibregl.Map the dispatcher uses. */
export interface ClickableMap {
  on(type: "click", listener: (event: ClickEvent) => void): unknown;
  off(type: "click", listener: (event: ClickEvent) => void): unknown;
  getLayer(id: string): unknown;
  queryRenderedFeatures(point: PointLike, options: { layers: string[] }): ClickedFeature[];
}

export type LayerClickHandler = (feature: ClickedFeature, tap: Tap) => void;

/**
 * @param resolveUnderTap asked on the tap itself when no handled layer was hit, for a feature
 *   that no layer draws, such as a parcel over a photo. Never asked while the map moves.
 * @returns a function that stops dispatching
 */
export function createClickDispatcher(
  map: ClickableMap,
  handlers: Partial<Record<string, LayerClickHandler>>,
  onNothingClicked?: () => void,
  resolveUnderTap?: (tap: Tap) => ClickedFeature | undefined,
): () => void {
  const listener = (event: ClickEvent) => {
    // Some layers are on the map only while a feature such as the 3D view is on.
    const layers = Object.keys(handlers).filter((id) => map.getLayer(id) !== undefined);
    const [topmost] = layers.length === 0 ? [] : map.queryRenderedFeatures(event.point, { layers });
    const clicked = topmost ?? resolveUnderTap?.(event.lngLat);
    if (clicked === undefined) {
      onNothingClicked?.();
      return;
    }
    handlers[clicked.layer.id]?.(clicked, event.lngLat);
  };

  map.on("click", listener);
  return () => map.off("click", listener);
}
