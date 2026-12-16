import { describe, expect, it } from "vitest";
import { contourInterval, heightRange, previewBounds } from "./parcelTerrain";
import type { ParcelShape } from "../api";

/** A field of about 713 by 1112 m with a hole in its western half. */
const field: ParcelShape = {
  type: "Polygon",
  coordinates: [
    [
      [15.0, 50.0],
      [15.01, 50.0],
      [15.01, 50.01],
      [15.0, 50.01],
      [15.0, 50.0],
    ],
    [
      [15.001, 50.001],
      [15.004, 50.001],
      [15.004, 50.009],
      [15.001, 50.009],
      [15.001, 50.001],
    ],
  ],
};

describe("the terrain around a parcel", () => {
  it("shows a square on the ground with the parcel in its middle", () => {
    const [west, south, east, north] = previewBounds(field);
    expect((west + east) / 2).toBeCloseTo(15.005, 6);
    expect((south + north) / 2).toBeCloseTo(50.005, 4);
    expect(east - west).toBeGreaterThan(0.01);
    // A degree of longitude is cos(50°) of a degree of latitude here.
    expect((north - south) / (east - west)).toBeCloseTo(Math.cos((50.005 * Math.PI) / 180), 3);
  });

  it("shows enough land around a tiny parcel", () => {
    const tiny: ParcelShape = {
      type: "Polygon",
      coordinates: [
        [
          [15, 50],
          [15.00001, 50],
          [15.00001, 50.00001],
          [15, 50],
        ],
      ],
    };
    const [west, , east] = previewBounds(tiny);
    // At least 120 m, and a degree is 71.5 km here.
    expect((east - west) * 71_500).toBeGreaterThan(115);
  });

  it("finds the lowest and the highest place of the parcel, not of the land around it", () => {
    // Heights rise by 100 m from west to east, over 15.00 to 15.02 E.
    const heights = new Float32Array(21 * 3).map((_, index) => (index % 21) * 5);
    const bounds = [15.0, 50.0, 15.02, 50.01] as const;
    const range = heightRange({ columns: 21, rows: 3, heights }, [...bounds], field);
    expect(range.lowest).toBeCloseTo(0, 3);
    expect(range.highest).toBeCloseTo(50, 3);
  });

  it("draws a readable number of contour lines", () => {
    expect(contourInterval(3)).toBe(1);
    expect(contourInterval(40)).toBe(5);
    expect(contourInterval(300)).toBe(50);
  });
});
