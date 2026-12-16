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

interface ClickEvent {
  point: PointLike;
}

/** The part of maplibregl.Map the dispatcher uses. */
export interface ClickableMap {
  on(type: "click", listener: (event: ClickEvent) => void): unknown;
  off(type: "click", listener: (event: ClickEvent) => void): unknown;
  getLayer(id: string): unknown;
  queryRenderedFeatures(point: PointLike, options: { layers: string[] }): ClickedFeature[];
}

export type LayerClickHandler = (feature: ClickedFeature) => void;

/**
 * @returns a function that stops dispatching
 */
export function createClickDispatcher(
  map: ClickableMap,
  handlers: Partial<Record<string, LayerClickHandler>>,
  onNothingClicked?: () => void,
): () => void {
  const listener = (event: ClickEvent) => {
    // Some layers are on the map only while a feature such as the 3D view is on.
    const layers = Object.keys(handlers).filter((id) => map.getLayer(id) !== undefined);
    const [topmost] = layers.length === 0 ? [] : map.queryRenderedFeatures(event.point, { layers });
    if (topmost === undefined) {
      onNothingClicked?.();
      return;
    }
    handlers[topmost.layer.id]?.(topmost);
  };

  map.on("click", listener);
  return () => map.off("click", listener);
}
