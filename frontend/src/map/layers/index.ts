import type { StyleSpecification } from "maplibre-gl";
import { background } from "./background";
import { basemap } from "./basemap";
import { boundaries } from "./boundaries";
import { boundaryLabels } from "./boundaryLabels";
import { GLYPHS } from "./fonts";
import { parcels } from "./parcels";
import type { MapLayerModule } from "./types";

/** Map layers from bottom to top. Adding a layer is one line here. */
export const mapLayers: readonly MapLayerModule[] = [
  background,
  basemap,
  parcels,
  boundaries,
  boundaryLabels,
];

export function buildStyle(layers: readonly MapLayerModule[]): StyleSpecification {
  return {
    version: 8,
    glyphs: GLYPHS,
    sources: Object.assign({}, ...layers.map((layer) => layer.sources)),
    layers: layers.flatMap((layer) => layer.layers),
  };
}
