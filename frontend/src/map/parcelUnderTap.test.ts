import { describe, expect, it } from "vitest";
import { parcelUnderTap } from "./parcelUnderTap";

type Geometry =
  | { type: "Polygon"; coordinates: number[][][] }
  | { type: "MultiPolygon"; coordinates: number[][][][] };

function square(west: number, south: number, size: number): number[][] {
  return [
    [west, south],
    [west + size, south],
    [west + size, south + size],
    [west, south + size],
    [west, south],
  ];
}

function mapWith(features: { id: number; geometry: Geometry }[]) {
  return {
    querySourceFeatures: () =>
      features.map(({ id, geometry }) => ({ id, properties: { area: 100 }, geometry })),
  };
}

describe("parcelUnderTap", () => {
  it("finds the parcel whose polygon holds the tapped point", () => {
    const map = mapWith([
      { id: 1, geometry: { type: "Polygon", coordinates: [square(15, 50, 0.001)] } },
      { id: 2, geometry: { type: "Polygon", coordinates: [square(15.01, 50, 0.001)] } },
    ]);

    const found = parcelUnderTap(map, { lng: 15.0105, lat: 50.0005 });

    expect(found?.id).toBe(2);
    expect(found?.layer.id).toBe("parcels-fill");
    expect(found?.properties).toEqual({ area: 100 });
  });

  it("skips a parcel whose hole holds the point", () => {
    const map = mapWith([
      {
        id: 1,
        geometry: {
          type: "Polygon",
          coordinates: [square(15, 50, 0.01), square(15.004, 50.004, 0.002)],
        },
      },
    ]);

    expect(parcelUnderTap(map, { lng: 15.005, lat: 50.005 })).toBeUndefined();
    expect(parcelUnderTap(map, { lng: 15.001, lat: 50.001 })?.id).toBe(1);
  });

  it("finds a parcel of several parts and none for a point outside all of them", () => {
    const map = mapWith([
      {
        id: 7,
        geometry: {
          type: "MultiPolygon",
          coordinates: [[square(15, 50, 0.001)], [square(15.1, 50, 0.001)]],
        },
      },
    ]);

    expect(parcelUnderTap(map, { lng: 15.1005, lat: 50.0005 })?.id).toBe(7);
    expect(parcelUnderTap(map, { lng: 15.05, lat: 50.0005 })).toBeUndefined();
  });
});
