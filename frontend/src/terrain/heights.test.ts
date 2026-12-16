import { describe, expect, it } from "vitest";
import { decodeTerrarium, heightAt, type HeightGrid, tilesFor } from "./heights";

describe("terrain heights", () => {
  // https://github.com/tilezen/joerd/blob/master/docs/formats.md#terrarium:
  // (red * 256 + green + blue / 256) - 32768
  it("decodes the terrarium encoding to metres", () => {
    const rgba = new Uint8ClampedArray([128, 0, 0, 255, 129, 31, 64, 255, 127, 255, 128, 255]);
    expect([...decodeTerrarium(rgba)]).toEqual([0, 287.25, -0.5]);
  });

  it("reads a height between the points of a grid", () => {
    const grid: HeightGrid = { columns: 2, rows: 2, heights: new Float32Array([0, 10, 20, 30]) };
    expect(heightAt(grid, 0, 0)).toBe(0);
    expect(heightAt(grid, 1, 0)).toBe(10);
    expect(heightAt(grid, 0.5, 0.5)).toBe(15);
    expect(heightAt(grid, 2, 2)).toBe(30);
  });

  // The okres Jičín reaches over the tiles 9/277/172 to 9/278/173, by the formula of
  // https://wiki.openstreetmap.org/wiki/Slippy_map_tilenames.
  it("finds the tiles of the okres at the zoom with enough detail", () => {
    const tiles = tilesFor([15.1042, 50.2753, 15.7416, 50.547], 400, 13);
    expect(tiles.z).toBe(9);
    expect([tiles.left, tiles.right, tiles.top, tiles.bottom]).toEqual([277, 278, 172, 173]);
  });

  it("never asks for a closer zoom than the archive has", () => {
    expect(tilesFor([15.35, 50.435, 15.351, 50.436], 128, 13).z).toBe(13);
  });
});
