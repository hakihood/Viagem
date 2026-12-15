import { describe, expect, it, vi } from "vitest";
import {
  createClickDispatcher,
  type ClickableMap,
  type ClickedFeature,
  type LayerClickHandler,
} from "./clickDispatcher";

type Listener = Parameters<ClickableMap["on"]>[1];

/**
 * Stands in for maplibregl.Map. Like MapLibre, queryRenderedFeatures returns only
 * features of the requested layers, topmost first.
 */
function fakeMap(renderedTopmostFirst: ClickedFeature[]) {
  let listener: Listener | undefined;
  const map: ClickableMap = {
    on: (_type, handler) => {
      listener = handler;
    },
    off: (_type, handler) => {
      if (listener === handler) listener = undefined;
    },
    queryRenderedFeatures: (_point, options) =>
      renderedTopmostFirst.filter((feature) => options.layers.includes(feature.layer.id)),
  };
  const click = () => listener?.({ point: [10, 20] });
  return { map, click };
}

// Structural stubs only: the dispatcher reads nothing but the layer id.
const upperFeature: ClickedFeature = { layer: { id: "upper-layer" }, properties: {} };
const lowerFeature: ClickedFeature = { layer: { id: "lower-layer" }, properties: {} };

describe("click dispatcher", () => {
  it("sends a click to the handler of the topmost clicked layer only", () => {
    const { map, click } = fakeMap([upperFeature, lowerFeature]);
    const onUpper = vi.fn<LayerClickHandler>();
    const onLower = vi.fn<LayerClickHandler>();
    createClickDispatcher(map, { "upper-layer": onUpper, "lower-layer": onLower });

    click();

    expect(onUpper).toHaveBeenCalledWith(upperFeature);
    expect(onLower).not.toHaveBeenCalled();
  });

  it("ignores layers without a handler", () => {
    const { map, click } = fakeMap([upperFeature, lowerFeature]);
    const onLower = vi.fn<LayerClickHandler>();
    createClickDispatcher(map, { "lower-layer": onLower });

    click();

    expect(onLower).toHaveBeenCalledWith(lowerFeature);
  });

  it("reports a click on no handled layer", () => {
    const { map, click } = fakeMap([]);
    const onNothing = vi.fn<() => void>();
    createClickDispatcher(map, { "upper-layer": vi.fn<LayerClickHandler>() }, onNothing);

    click();

    expect(onNothing).toHaveBeenCalledOnce();
  });

  it("stops dispatching once disposed", () => {
    const { map, click } = fakeMap([upperFeature]);
    const onUpper = vi.fn<LayerClickHandler>();
    const dispose = createClickDispatcher(map, { "upper-layer": onUpper });

    dispose();
    click();

    expect(onUpper).not.toHaveBeenCalled();
  });
});
