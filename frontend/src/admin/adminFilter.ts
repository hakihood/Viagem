import type { ExpressionSpecification } from "maplibre-gl";

/**
 * The admin filters of the map. They read the feature state that the admin attributes
 * put on each parcel, because the public tiles carry no admin data (ADR 0004).
 */
export interface AdminFilter {
  /** The least základní cena podle BPEJ in Kč, null for any. */
  minPrice: number | null;
  /** A BPEJ code or its first digits, empty for any. */
  bpej: string;
  /** Třídy ochrany 1 to 5, a parcel matches with a díl in any of them. */
  classes: ReadonlySet<number>;
}

export const NO_ADMIN_FILTER: AdminFilter = { minPrice: null, bpej: "", classes: new Set() };

/** The admin attributes of parcels, column wise as GET /api/admin/parcels/attributes gives them. */
export interface ParcelAttributes {
  ids: number[];
  /** Základní cena podle BPEJ in whole Kč, null when it cannot be determined. */
  basePrice: (number | null)[];
  /** The digits of the třídy ochrany of the díly, "14" for I and IV. */
  protectionClasses: string[];
  /** The BPEJ codes of the díly separated by commas. */
  bpej: string[];
}

export interface ParcelState {
  price: number | null;
  classes: string;
  bpej: string;
}

export function parcelStates(attributes: ParcelAttributes): [number, ParcelState][] {
  return attributes.ids.map((id, index) => [
    id,
    {
      price: attributes.basePrice[index] ?? null,
      classes: attributes.protectionClasses[index] ?? "",
      bpej: attributes.bpej[index] ?? "",
    },
  ]);
}

/**
 * Whether the attributes must be on the parcels. They slow every new tile, so they load only
 * for an admin filter or while the 3D view raises parcels by their price.
 */
export function adminAttributesWanted({
  filtering,
  priceHeights,
}: {
  filtering: boolean;
  priceHeights: boolean;
}): boolean {
  return filtering || priceHeights;
}

function stateText(key: keyof ParcelState): ExpressionSpecification {
  return ["to-string", ["coalesce", ["feature-state", key], ""]];
}

/**
 * A MapLibre expression over the feature state that is true for matching parcels, or null
 * when no admin filter is on. Feature state works in paint properties only, not in filters.
 */
export function adminMatchExpression(filter: AdminFilter): ExpressionSpecification | null {
  const conditions: ExpressionSpecification[] = [];
  if (filter.minPrice !== null) {
    conditions.push([
      ">=",
      ["to-number", ["coalesce", ["feature-state", "price"], -1]],
      filter.minPrice,
    ]);
  }
  if (filter.bpej !== "") {
    // A comma before every code, so the text matches the beginning of a code only.
    conditions.push(["in", `,${filter.bpej}`, ["concat", ",", stateText("bpej")]]);
  }
  if (filter.classes.size > 0) {
    conditions.push([
      "any",
      ...[...filter.classes].map((value): ExpressionSpecification => [
        "in",
        String(value),
        stateText("classes"),
      ]),
    ]);
  }
  return conditions.length === 0 ? null : ["all", ...conditions];
}
