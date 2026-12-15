import type { LayerSpecification, StyleSpecification } from "maplibre-gl";
import { defaultChoice, layerVisibility } from "../layerChoice";
import { background } from "./background";
import { basemap, cadastralMap, orthophoto } from "./cuzk";
import { floodZones, lpis, protectedAreas } from "./overlays";
import { parcels } from "./parcels";
import type { MapLayerModule } from "./types";

/** Map layers from bottom to top. Adding a layer is one line here. */
export const mapLayers: readonly MapLayerModule[] = [
  background,
  basemap,
  orthophoto,
  parcels,
  cadastralMap,
  lpis,
  floodZones,
  protectedAreas,
];

/** The style with every layer, those of the default layer choice visible. */
export function buildStyle(layers: readonly MapLayerModule[]): StyleSpecification {
  const visibility = layerVisibility(layers, defaultChoice(layers));
  const styleLayers: LayerSpecification[] = [];
  for (const layer of layers.flatMap((module) => module.layers)) {
    // A copy, so the modules keep their own specification.
    const copy = structuredClone(layer);
    copy.layout = Object.assign(copy.layout ?? {}, {
      visibility: visibility[layer.id] ?? "visible",
    });
    styleLayers.push(copy);
  }
  return {
    version: 8,
    sources: Object.assign({}, ...layers.map((layer) => layer.sources)),
    layers: styleLayers,
  };
}
