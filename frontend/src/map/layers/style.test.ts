import { validateStyleMin } from "@maplibre/maplibre-gl-style-spec";
import { describe, expect, it } from "vitest";
import { buildStyle, mapLayers } from ".";

describe("map style", () => {
  // The map skips MapLibre's own check of the style to start faster, so it is checked here.
  it("passes MapLibre's validation", () => {
    expect(validateStyleMin(buildStyle(mapLayers))).toEqual([]);
  });
});
