import { describe, expect, it, vi } from "vitest";
import type { ClickedFeature, Tap } from "./clickDispatcher";
import { clickHandlersFor } from "./layerClicks";

// Structural stubs: the module and layer ids are the only parts clickHandlersFor reads.
const feature: ClickedFeature = { layer: { id: "upper-fill" }, properties: {} };
const context = { name: "context" };
const tap = { lng: 15.35, lat: 50.43 };

describe("click handlers from layer modules", () => {
  it("routes every MapLibre layer of a clickable module to its onClick, with the context and the tap", () => {
    const onClick = vi.fn<(clicked: ClickedFeature, received: typeof context, at: Tap) => void>();
    const handlers = clickHandlersFor(
      [{ layers: [{ id: "upper-fill" }, { id: "upper-outline" }], onClick }],
      context,
    );

    expect(Object.keys(handlers)).toEqual(["upper-fill", "upper-outline"]);
    handlers["upper-fill"]?.(feature, tap);
    expect(onClick).toHaveBeenCalledWith(feature, context, tap);
  });

  it("registers nothing for a module without onClick", () => {
    const handlers = clickHandlersFor([{ layers: [{ id: "lower-fill" }] }], context);

    expect(handlers).toEqual({});
  });
});
