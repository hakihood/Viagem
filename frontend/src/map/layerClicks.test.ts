import { describe, expect, it, vi } from "vitest";
import type { ClickedFeature } from "./clickDispatcher";
import { clickHandlersFor } from "./layerClicks";

// Structural stubs: the module and layer ids are the only parts clickHandlersFor reads.
const feature: ClickedFeature = { layer: { id: "upper-fill" }, properties: {} };
const context = { name: "context" };

describe("click handlers from layer modules", () => {
  it("routes every MapLibre layer of a clickable module to its onClick, with the context", () => {
    const onClick = vi.fn<(clicked: ClickedFeature, received: typeof context) => void>();
    const handlers = clickHandlersFor(
      [{ layers: [{ id: "upper-fill" }, { id: "upper-outline" }], onClick }],
      context,
    );

    expect(Object.keys(handlers)).toEqual(["upper-fill", "upper-outline"]);
    handlers["upper-fill"]?.(feature);
    expect(onClick).toHaveBeenCalledWith(feature, context);
  });

  it("registers nothing for a module without onClick", () => {
    const handlers = clickHandlersFor([{ layers: [{ id: "lower-fill" }] }], context);

    expect(handlers).toEqual({});
  });
});
