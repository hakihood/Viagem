import { validateStyleMin } from "@maplibre/maplibre-gl-style-spec";
import { describe, expect, it } from "vitest";
import { adminMatchExpression } from "../admin/adminFilter";
import { buildStyle, mapLayers } from "./layers";
import { enterThreeD, leaveThreeD, showHeights, type ThreeDMap } from "./threeD";

/** Keeps the style as MapLibre would, so a test can look at what the 3D view left in it. */
function fakeMap() {
  const style = buildStyle(mapLayers);
  let terrain: unknown = null;
  let pitch = 0;
  const map: ThreeDMap = {
    getSource: (id) => style.sources[id],
    addSource: (id, source) => {
      style.sources[id] = source;
    },
    removeSource: (id) => {
      delete style.sources[id];
    },
    getLayer: (id) => style.layers.find((layer) => layer.id === id),
    addLayer: (layer, before) => {
      const index = style.layers.findIndex(({ id }) => id === before);
      style.layers.splice(index, 0, layer);
    },
    removeLayer: (id) => {
      style.layers = style.layers.filter((layer) => layer.id !== id);
    },
    setTerrain: (value) => {
      terrain = value;
    },
    easeTo: (options) => {
      pitch = options.pitch;
    },
  };
  return {
    map,
    style,
    terrain: () => terrain,
    pitch: () => pitch,
  };
}

describe("the 3D view of the map", () => {
  it("costs the 2D map nothing: leaving it puts back the very style it found", () => {
    const { map, style, terrain, pitch } = fakeMap();

    enterThreeD(map);
    showHeights(map, "area", null);
    expect(terrain()).not.toBeNull();
    expect(pitch()).toBeGreaterThan(0);
    expect(style).not.toEqual(buildStyle(mapLayers));

    leaveThreeD(map);
    expect(terrain()).toBeNull();
    expect(pitch()).toBe(0);
    expect(style).toEqual(buildStyle(mapLayers));
  });

  it.each(["area", "price"] as const)("passes MapLibre's validation with heights by %s", (by) => {
    const { map, style } = fakeMap();
    enterThreeD(map);
    showHeights(
      map,
      by,
      adminMatchExpression({ minPrice: 1000, bpej: "3", classes: new Set([1]) }),
    );
    expect(validateStyleMin(style)).toEqual([]);
  });

  it("shows only the terrain when no heights are wanted", () => {
    const { map, style } = fakeMap();
    enterThreeD(map);
    showHeights(map, "area", null);
    showHeights(map, "none", null);
    expect(style.layers).toEqual(buildStyle(mapLayers).layers);
  });
});
