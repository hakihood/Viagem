import { type MouseEvent, useCallback } from "react";
import { AREA_RANGES, type ParcelFilter } from "./parcelFilter";

/**
 * Druhy pozemku with their names from the ČÚZK code list SC_D_POZEMKU, in the order a
 * land buyer looks for them. Code 8 is no longer valid and not offered.
 */
const LAND_TYPES: readonly { code: number; name: string }[] = [
  { code: 2, name: "orná půda" },
  { code: 7, name: "trvalý travní porost" },
  { code: 10, name: "lesní pozemek" },
  { code: 5, name: "zahrada" },
  { code: 6, name: "ovocný sad" },
  { code: 3, name: "chmelnice" },
  { code: 4, name: "vinice" },
  { code: 11, name: "vodní plocha" },
  { code: 14, name: "ostatní plocha" },
  { code: 13, name: "zastavěná plocha a nádvoří" },
];

function toggled<T>(set: ReadonlySet<T>, value: T): ReadonlySet<T> {
  const next = new Set(set);
  if (!next.delete(value)) next.add(value);
  return next;
}

interface FilterChipsProps {
  filter: ParcelFilter;
  onChange: (filter: ParcelFilter) => void;
}

/** One scrollable row of chips, druh pozemku first, then výměra. */
export function FilterChips({ filter, onChange }: FilterChipsProps) {
  const toggle = useCallback(
    (event: MouseEvent<HTMLButtonElement>) => {
      const { landType, areaRange } = event.currentTarget.dataset;
      if (landType !== undefined) {
        onChange({ ...filter, landTypes: toggled(filter.landTypes, Number(landType)) });
      } else if (areaRange !== undefined) {
        onChange({ ...filter, areaRanges: toggled(filter.areaRanges, areaRange) });
      }
    },
    [filter, onChange],
  );

  return (
    // A fieldset is as wide as its content unless told otherwise, and would push the map aside.
    <fieldset className="mx-auto mt-2 flex w-full max-w-xl min-w-0 gap-2 overflow-x-auto pb-1">
      <legend className="sr-only">Zvýraznit parcely</legend>
      {LAND_TYPES.map(({ code, name }) => (
        <button
          key={code}
          type="button"
          data-land-type={code}
          aria-pressed={filter.landTypes.has(code)}
          onClick={toggle}
          className={chipClass(filter.landTypes.has(code))}
        >
          {name}
        </button>
      ))}
      {AREA_RANGES.map(({ id, label }) => (
        <button
          key={id}
          type="button"
          data-area-range={id}
          aria-pressed={filter.areaRanges.has(id)}
          onClick={toggle}
          className={chipClass(filter.areaRanges.has(id))}
        >
          {label}
        </button>
      ))}
    </fieldset>
  );
}

function chipClass(pressed: boolean): string {
  return `min-h-11 shrink-0 rounded-full px-4 text-sm whitespace-nowrap shadow ${pressed ? "bg-ink text-paper" : "bg-white"}`;
}
