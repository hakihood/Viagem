/** A parcel picked on the map for a nabídka k prodeji, with what its tile says about it. */
export interface SelectedParcel {
  /** RÚIAN id. */
  id: number;
  /** Parcelní číslo, for example "st. 11/4". */
  number: string;
  /** Výměra in m² as registered in the cadastre. */
  area: number;
  /** The spoluvlastnický podíl as typed, empty for the whole parcel. */
  share: string;
}

export type OfferSelection = readonly SelectedParcel[];

export const EMPTY_SELECTION: OfferSelection = [];

/** Adds the parcel, or removes it when it is already selected. */
export function toggleParcel(
  selection: OfferSelection,
  parcel: Omit<SelectedParcel, "share">,
): OfferSelection {
  return selection.some((selected) => selected.id === parcel.id)
    ? selection.filter((selected) => selected.id !== parcel.id)
    : [...selection, { ...parcel, share: "" }];
}

export function setShare(selection: OfferSelection, id: number, share: string): OfferSelection {
  return selection.map((parcel) => (parcel.id === id ? { ...parcel, share } : parcel));
}

export function totalArea(selection: OfferSelection): number {
  return selection.reduce((sum, parcel) => sum + parcel.area, 0);
}

export type ParsedShare = { valid: true; share: string | null } | { valid: false };

/**
 * Reads a podíl such as 1/4. Empty or 1/1 is the whole parcel, which the server
 * stores as no podíl. The same rules apply on the server.
 */
export function parseShare(text: string): ParsedShare {
  const trimmed = text.trim();
  if (trimmed === "") return { valid: true, share: null };
  const match = /^(\d{1,12})\s*\/\s*(\d{1,12})$/.exec(trimmed);
  if (match === null) return { valid: false };
  const numerator = Number(match[1]);
  const denominator = Number(match[2]);
  if (numerator < 1 || numerator > denominator) return { valid: false };
  return { valid: true, share: numerator === denominator ? null : `${numerator}/${denominator}` };
}

export function isReadyToSend(selection: OfferSelection): boolean {
  return selection.length > 0 && selection.every((parcel) => parseShare(parcel.share).valid);
}
