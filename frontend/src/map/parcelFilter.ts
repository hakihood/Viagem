import type { ExpressionSpecification } from "maplibre-gl";

/** A range of výměra in m², from min inclusive to max exclusive. */
export interface AreaRange {
  id: string;
  label: string;
  min?: number;
  max?: number;
}

/** The výměra chips. The bounds are our choice, round numbers a buyer thinks in. */
export const AREA_RANGES: readonly AreaRange[] = [
  { id: "small", label: "do 1 000 m²", max: 1000 },
  { id: "medium", label: "1 000 až 10 000 m²", min: 1000, max: 10_000 },
  { id: "large", label: "nad 1 ha", min: 10_000 },
];

/**
 * The chips that are on. Chips of one kind widen the match, the two kinds narrow it:
 * a parcel matches when it has one of the druhy pozemku and lies in one of the ranges.
 */
export interface ParcelFilter {
  landTypes: ReadonlySet<number>;
  areaRanges: ReadonlySet<string>;
}

export const NO_FILTER: ParcelFilter = { landTypes: new Set(), areaRanges: new Set() };

function inRange(range: AreaRange): ExpressionSpecification {
  const area: ExpressionSpecification = ["get", "area"];
  const conditions: ExpressionSpecification[] = [];
  if (range.min !== undefined) conditions.push([">=", area, range.min]);
  if (range.max !== undefined) conditions.push(["<", area, range.max]);
  return ["all", ...conditions];
}

/**
 * A MapLibre expression over the tile attributes land_type and area that is true for
 * matching parcels, or null when no chip is on and every parcel matches.
 */
export function matchExpression(filter: ParcelFilter): ExpressionSpecification | null {
  const conditions: ExpressionSpecification[] = [];
  if (filter.landTypes.size > 0) {
    conditions.push(["in", ["get", "land_type"], ["literal", [...filter.landTypes]]]);
  }
  const ranges = AREA_RANGES.filter((range) => filter.areaRanges.has(range.id));
  if (ranges.length > 0) conditions.push(["any", ...ranges.map(inRange)]);
  return conditions.length === 0 ? null : ["all", ...conditions];
}
