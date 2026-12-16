import { describe, expect, it, vi } from "vitest";
import {
  createClickDispatcher,
  type ClickableMap,
  type ClickedFeature,
  type LayerClickHandler,
} from "./clickDispatcher";

const TAP = { lng: 15.35, lat: 50.43 };

type Listener = Parameters<ClickableMap["on"]>[1];

/** A layer that is added to the map only while its feature is on. */
const ABSENT_LAYER = "absent-layer";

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
    getLayer: (id) => (id === ABSENT_LAYER ? undefined : { id }),
    queryRenderedFeatures: (_point, options) => {
      if (options.layers.includes(ABSENT_LAYER)) throw new Error("The layer is not on the map");
      return renderedTopmostFirst.filter((feature) => options.layers.includes(feature.layer.id));
    },
  };
  const click = () => listener?.({ point: [10, 20], lngLat: TAP });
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

    expect(onUpper).toHaveBeenCalledWith(upperFeature, TAP);
    expect(onLower).not.toHaveBeenCalled();
  });

  it("ignores layers without a handler", () => {
    const { map, click } = fakeMap([upperFeature, lowerFeature]);
    const onLower = vi.fn<LayerClickHandler>();
    createClickDispatcher(map, { "lower-layer": onLower });

    click();

    expect(onLower).toHaveBeenCalledWith(lowerFeature, TAP);
  });

  it("does not ask for a layer that is not on the map now", () => {
    const { map, click } = fakeMap([lowerFeature]);
    const onLower = vi.fn<LayerClickHandler>();
    createClickDispatcher(map, {
      [ABSENT_LAYER]: vi.fn<LayerClickHandler>(),
      "lower-layer": onLower,
    });

    click();

    expect(onLower).toHaveBeenCalledWith(lowerFeature, TAP);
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

  it("sends a click on no handled layer to the parcel found under the tap, when there is one", () => {
    const { map, click } = fakeMap([]);
    const onParcel = vi.fn<LayerClickHandler>();
    const onNothing = vi.fn<() => void>();
    const parcel: ClickedFeature = { id: 5, layer: { id: "parcel-layer" }, properties: {} };
    const resolve = vi.fn<(tap: typeof TAP) => ClickedFeature | undefined>(() => parcel);
    createClickDispatcher(map, { "parcel-layer": onParcel }, onNothing, resolve);

    click();

    expect(resolve).toHaveBeenCalledWith(TAP);
    expect(onParcel).toHaveBeenCalledWith(parcel, TAP);
    expect(onNothing).not.toHaveBeenCalled();
  });

  it("does not look under the tap when a layer took the click", () => {
    const { map, click } = fakeMap([upperFeature]);
    const resolve = vi.fn<(tap: typeof TAP) => ClickedFeature | undefined>();
    createClickDispatcher(map, { "upper-layer": vi.fn<LayerClickHandler>() }, undefined, resolve);

    click();

    expect(resolve).not.toHaveBeenCalled();
  });

  it("reports nothing clicked when no parcel is under the tap either", () => {
    const { map, click } = fakeMap([]);
    const onNothing = vi.fn<() => void>();
    createClickDispatcher(map, {}, onNothing, () => undefined);

    click();

    expect(onNothing).toHaveBeenCalledOnce();
  });
});
