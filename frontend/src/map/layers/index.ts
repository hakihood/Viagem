import type { StyleSpecification } from "maplibre-gl";
import { background } from "./background";
import { parcels } from "./parcels";
import type { MapLayerModule } from "./types";

/** Map layers from bottom to top. Adding a layer is one line here. */
export const mapLayers: readonly MapLayerModule[] = [background, parcels];

export function buildStyle(layers: readonly MapLayerModule[]): StyleSpecification {
  return {
    version: 8,
    sources: Object.assign({}, ...layers.map((layer) => layer.sources)),
    layers: layers.flatMap((layer) => layer.layers),
  };
}
