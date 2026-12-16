import { createExpression } from "@maplibre/maplibre-gl-style-spec";
import { describe, expect, it } from "vitest";
import {
  type AdminFilter,
  adminAttributesWanted,
  adminMatchExpression,
  NO_ADMIN_FILTER,
  parcelStates,
} from "./adminFilter";

/**
 * Evaluates the expression the way MapLibre does for a paint property, on a parcel with
 * this feature state. The attributes of 1042/16 in KÚ Jičín and 68/2 in KÚ Veliš are those
 * the admin endpoint gives for the RÚIAN excerpts (tests/Feature/AdminMapTest.php).
 */
function matches(filter: AdminFilter, state: Record<string, unknown>): boolean {
  const expression = adminMatchExpression(filter);
  if (expression === null) return true;
  const compiled = createExpression(expression, "paint", {
    type: "boolean",
    "property-type": "data-driven",
    transition: false,
    expression: { interpolated: false, parameters: ["zoom", "feature", "feature-state"] },
  });
  if (compiled.result !== "success") throw new Error(JSON.stringify(compiled.value));
  return compiled.value.evaluate({ zoom: 14 }, { type: 3, properties: {} }, state) === true;
}

const ORCHARD = { price: 118_897, classes: "14", bpej: "31000,32001,32011" };

describe("admin filter", () => {
  it("matches every parcel while no admin filter is on", () => {
    expect(adminMatchExpression(NO_ADMIN_FILTER)).toBeNull();
  });

  it("matches a základní cena podle BPEJ from the least one on", () => {
    expect(matches({ ...NO_ADMIN_FILTER, minPrice: 118_897 }, ORCHARD)).toBe(true);
    expect(matches({ ...NO_ADMIN_FILTER, minPrice: 118_898 }, ORCHARD)).toBe(false);
  });

  it("matches a BPEJ code or its beginning in any bonitovaný díl", () => {
    expect(matches({ ...NO_ADMIN_FILTER, bpej: "32011" }, ORCHARD)).toBe(true);
    expect(matches({ ...NO_ADMIN_FILTER, bpej: "320" }, ORCHARD)).toBe(true);
    // 2001 is inside 32001 but no code starts with it.
    expect(matches({ ...NO_ADMIN_FILTER, bpej: "2001" }, ORCHARD)).toBe(false);
  });

  it("matches any of the chosen třídy ochrany", () => {
    expect(matches({ ...NO_ADMIN_FILTER, classes: new Set([2, 4]) }, ORCHARD)).toBe(true);
    expect(matches({ ...NO_ADMIN_FILTER, classes: new Set([2, 3]) }, ORCHARD)).toBe(false);
  });

  it("leaves out parcels without bonitované díly or without a price", () => {
    expect(matches({ ...NO_ADMIN_FILTER, minPrice: 1 }, {})).toBe(false);
    expect(matches({ ...NO_ADMIN_FILTER, minPrice: 1 }, { ...ORCHARD, price: null })).toBe(false);
    expect(matches({ ...NO_ADMIN_FILTER, bpej: "3" }, {})).toBe(false);
    expect(matches({ ...NO_ADMIN_FILTER, classes: new Set([1]) }, {})).toBe(false);
  });

  it("needs every admin filter that is on", () => {
    const filter = { minPrice: 100_000, bpej: "31", classes: new Set([1]) };

    expect(matches(filter, ORCHARD)).toBe(true);
    expect(matches({ ...filter, bpej: "36" }, ORCHARD)).toBe(false);
  });

  it("turns the column wise attributes into the feature state of each parcel", () => {
    expect(
      parcelStates({
        ids: [1_761_072_604, 1_923_921_604],
        basePrice: [118_897, 25_810],
        protectionClasses: ["14", "1"],
        bpej: ["31000,32001,32011", "31100"],
      }),
    ).toEqual([
      [1_761_072_604, ORCHARD],
      [1_923_921_604, { price: 25_810, classes: "1", bpej: "31100" }],
    ]);
  });
});

describe("adminAttributesWanted", () => {
  it("loads nothing while no admin filter and no price 3D needs the attributes", () => {
    expect(adminAttributesWanted({ filtering: false, priceHeights: false })).toBe(false);
  });

  it("loads them for an admin filter", () => {
    expect(adminAttributesWanted({ filtering: true, priceHeights: false })).toBe(true);
  });

  it("loads them while the parcels are raised by their price", () => {
    expect(adminAttributesWanted({ filtering: false, priceHeights: true })).toBe(true);
  });
});
