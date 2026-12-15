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

const parcel: ClickedFeature = { layer: { id: "parcels-fill" }, properties: { id: 1 } };
const boundary: ClickedFeature = { layer: { id: "boundaries" }, properties: { id: 2 } };

describe("click dispatcher", () => {
  it("sends a click to the handler of the topmost clicked layer only", () => {
    const { map, click } = fakeMap([parcel, boundary]);
    const onParcel = vi.fn<LayerClickHandler>();
    const onBoundary = vi.fn<LayerClickHandler>();
    createClickDispatcher(map, { "parcels-fill": onParcel, boundaries: onBoundary });

    click();

    expect(onParcel).toHaveBeenCalledWith(parcel);
    expect(onBoundary).not.toHaveBeenCalled();
  });

  it("ignores layers without a handler", () => {
    const { map, click } = fakeMap([parcel, boundary]);
    const onBoundary = vi.fn<LayerClickHandler>();
    createClickDispatcher(map, { boundaries: onBoundary });

    click();

    expect(onBoundary).toHaveBeenCalledWith(boundary);
  });

  it("reports a click on no handled layer", () => {
    const { map, click } = fakeMap([]);
    const onNothing = vi.fn<() => void>();
    createClickDispatcher(map, { "parcels-fill": vi.fn<LayerClickHandler>() }, onNothing);

    click();

    expect(onNothing).toHaveBeenCalledOnce();
  });

  it("stops dispatching once disposed", () => {
    const { map, click } = fakeMap([parcel]);
    const onParcel = vi.fn<LayerClickHandler>();
    const dispose = createClickDispatcher(map, { "parcels-fill": onParcel });

    dispose();
    click();

    expect(onParcel).not.toHaveBeenCalled();
  });
});
