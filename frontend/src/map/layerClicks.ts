import type { ClickedFeature, LayerClickHandler, Tap } from "./clickDispatcher";

/** The parts of a map layer module that decide where its clicks go. */
interface ClickableModule<Context> {
  layers: readonly { id: string }[];
  addedLayers?: readonly string[];
  onClick?: (feature: ClickedFeature, context: Context, tap: Tap) => void;
}

/**
 * Builds the click dispatcher's handlers from the layer modules: every MapLibre
 * layer of a module with onClick sends its clicks there, together with the context.
 */
export function clickHandlersFor<Context>(
  modules: readonly ClickableModule<Context>[],
  context: Context,
): Partial<Record<string, LayerClickHandler>> {
  const handlers: Partial<Record<string, LayerClickHandler>> = {};
  for (const { layers, addedLayers = [], onClick } of modules) {
    if (onClick === undefined) continue;
    for (const id of [...layers.map((layer) => layer.id), ...addedLayers]) {
      handlers[id] = (feature, tap) => onClick(feature, context, tap);
    }
  }
  return handlers;
}
