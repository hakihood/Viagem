import { type MouseEvent, useCallback, useState } from "react";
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

const SHOWN_LAND_TYPES = new Set([2, 10]);
const FIRST_LAND_TYPES = LAND_TYPES.filter(({ code }) => SHOWN_LAND_TYPES.has(code));
const MORE_LAND_TYPES = LAND_TYPES.filter(({ code }) => !SHOWN_LAND_TYPES.has(code));

/**
 * A vertical list of filters: výměra, orná půda and lesní pozemek first, the other druhy
 * pozemku behind "Zobrazit více".
 */
export function FilterChips({ filter, onChange }: FilterChipsProps) {
  const [more, setMore] = useState(false);
  const toggleMore = useCallback(() => setMore((shown) => !shown), []);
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
  const landButton = ({ code, name }: { code: number; name: string }) => (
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
  );

  return (
    <fieldset className="flex w-full min-w-0 flex-col gap-1.5">
      <legend className="mb-1 text-sm font-medium">Zvýraznit parcely</legend>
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
      {FIRST_LAND_TYPES.map(landButton)}
      {more && MORE_LAND_TYPES.map(landButton)}
      <button
        type="button"
        aria-expanded={more}
        onClick={toggleMore}
        className="min-h-9 cursor-pointer rounded-lg px-3 text-left text-sm underline hover:bg-black/5"
      >
        {more ? "Zobrazit méně" : "Zobrazit více"}
      </button>
    </fieldset>
  );
}

function chipClass(pressed: boolean): string {
  return `min-h-10 w-full cursor-pointer rounded-lg border px-3 text-left text-sm ${pressed ? "border-ink bg-ink text-paper hover:bg-ink/85" : "border-black/15 bg-white hover:bg-black/5"}`;
}
