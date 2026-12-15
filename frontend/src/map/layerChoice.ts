import type { DataSourceId } from "../dataSources";

/** The basemap of our own: plain paper with the parcels coloured by druh pozemku. */
export const OWN_BASEMAP = "background";

/** How a map layer module appears in the layers panel. */
export interface LayerInfo {
  /** One basemap is shown at a time, overlays can be combined. */
  group: "basemap" | "overlay";
  /** The name in the layers panel. */
  label: string;
  /** Where the data come from, shown behind the ⓘ. */
  dataSources: readonly DataSourceId[];
  visibleByDefault: boolean;
  /** A short hint under the name, for example from which zoom the layer shows. */
  hint?: string;
}

/** The parts of a map layer module the layer choice reads. */
export interface ChoosableModule {
  id: string;
  sources: Record<string, unknown>;
  layers: readonly { id: string }[];
  info?: LayerInfo;
  /** MapLibre layers shown only over our own basemap, as they would hide any other. */
  ownBasemapOnly?: readonly string[];
}

export interface LayerChoice {
  /** The id of the module of the chosen basemap. */
  basemap: string;
  /** The ids of the modules of the overlays that are on. */
  overlays: readonly string[];
}

export function defaultChoice(modules: readonly ChoosableModule[]): LayerChoice {
  const basemap =
    modules.find((module) => module.info?.group === "basemap" && module.info.visibleByDefault)
      ?.id ?? OWN_BASEMAP;
  const overlays = modules
    .filter((module) => module.info?.group === "overlay" && module.info.visibleByDefault)
    .map((module) => module.id);
  return { basemap, overlays };
}

export function chooseBasemap(choice: LayerChoice, basemap: string): LayerChoice {
  return { ...choice, basemap };
}

export function toggleOverlay(choice: LayerChoice, overlay: string): LayerChoice {
  const overlays = choice.overlays.includes(overlay)
    ? choice.overlays.filter((id) => id !== overlay)
    : [...choice.overlays, overlay];
  return { ...choice, overlays };
}

function isShown(module: ChoosableModule, choice: LayerChoice): boolean {
  if (module.info === undefined) return true;
  return module.info.group === "basemap"
    ? module.id === choice.basemap
    : choice.overlays.includes(module.id);
}

/** The visibility of every MapLibre layer for the choice, by layer id. */
export function layerVisibility(
  modules: readonly ChoosableModule[],
  choice: LayerChoice,
): Record<string, "visible" | "none"> {
  const visibility: Record<string, "visible" | "none"> = {};
  for (const module of modules) {
    const shown = isShown(module, choice);
    for (const { id } of module.layers) {
      const hiddenByBasemap =
        choice.basemap !== OWN_BASEMAP && (module.ownBasemapOnly?.includes(id) ?? false);
      visibility[id] = shown && !hiddenByBasemap ? "visible" : "none";
    }
  }
  return visibility;
}

/**
 * The choosable layer a failed source belongs to, so the map can say which one did not load.
 * Null for sources of layers that are always on and for errors of no source.
 */
export function failedLayer(
  modules: readonly ChoosableModule[],
  sourceId: string | undefined,
): LayerInfo | null {
  if (sourceId === undefined) return null;
  const module = modules.find((candidate) => sourceId in candidate.sources);
  return module?.info ?? null;
}
