import { featureFilter } from "@maplibre/maplibre-gl-style-spec";
import { describe, expect, it } from "vitest";
import { AREA_RANGES, NO_FILTER, matchExpression, type ParcelFilter } from "./parcelFilter";

/** Evaluates the filter the way MapLibre does, on a parcel with these tile attributes. */
function matches(filter: ParcelFilter, parcel: { land_type: number; area: number }): boolean {
  const expression = matchExpression(filter);
  if (expression === null) return true;
  const compiled = featureFilter(expression, "layers[0].filter");
  return compiled.filter({ zoom: 14 }, { type: 3, properties: parcel });
}

function withChips(landTypes: number[], areaRanges: string[]): ParcelFilter {
  return { landTypes: new Set(landTypes), areaRanges: new Set(areaRanges) };
}

const ARABLE = 2;
const MEADOW = 7;
const FOREST = 10;

describe("parcel filter", () => {
  it("matches every parcel while no chip is on", () => {
    expect(matchExpression(NO_FILTER)).toBeNull();
  });

  it("matches any of the chosen druhy pozemku", () => {
    const filter = withChips([ARABLE, MEADOW], []);

    expect(matches(filter, { land_type: ARABLE, area: 500 })).toBe(true);
    expect(matches(filter, { land_type: MEADOW, area: 500 })).toBe(true);
    expect(matches(filter, { land_type: FOREST, area: 500 })).toBe(false);
  });

  it("puts a výměra on the boundary of two ranges into the upper one", () => {
    const small = withChips([], ["small"]);
    const medium = withChips([], ["medium"]);

    expect(matches(small, { land_type: ARABLE, area: 999 })).toBe(true);
    expect(matches(small, { land_type: ARABLE, area: 1000 })).toBe(false);
    expect(matches(medium, { land_type: ARABLE, area: 1000 })).toBe(true);
    expect(matches(medium, { land_type: ARABLE, area: 10_000 })).toBe(false);
    expect(matches(withChips([], ["large"]), { land_type: ARABLE, area: 10_000 })).toBe(true);
  });

  it("needs both a chosen druh pozemku and a chosen výměra when chips of both kinds are on", () => {
    const filter = withChips([ARABLE], ["large"]);

    expect(matches(filter, { land_type: ARABLE, area: 25_000 })).toBe(true);
    expect(matches(filter, { land_type: ARABLE, area: 800 })).toBe(false);
    expect(matches(filter, { land_type: FOREST, area: 25_000 })).toBe(false);
  });

  it("tells the výměra ranges apart on the rounded area of far tiles", () => {
    // Far tiles round the area down to one significant digit (ParcelTileLayer). A bound
    // with more digits would put a parcel of 1 499 m², rounded to 1 000, on the wrong side
    // of a bound at 1 200.
    const bounds = AREA_RANGES.flatMap(({ min, max }) => [min, max]).filter(
      (bound) => bound !== undefined,
    );

    expect(bounds).toEqual([1000, 1000, 10_000, 10_000]);
    expect(bounds.filter((bound) => !/^[1-9]0*$/.test(String(bound)))).toEqual([]);
  });
});
