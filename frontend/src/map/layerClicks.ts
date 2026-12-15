import type { ClickedFeature, LayerClickHandler } from "./clickDispatcher";

/** The parts of a map layer module that decide where its clicks go. */
interface ClickableModule<Context> {
  layers: readonly { id: string }[];
  onClick?: (feature: ClickedFeature, context: Context) => void;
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
  for (const { layers, onClick } of modules) {
    if (onClick === undefined) continue;
    for (const layer of layers) {
      handlers[layer.id] = (feature) => onClick(feature, context);
    }
  }
  return handlers;
}
