import type { Map as MapLibreMap } from "maplibre-gl";
import { type ChangeEvent, type FormEvent, useCallback, useId, useState } from "react";
import { parcelFeature } from "../map/layers/parcels";
import { AcquisitionColours } from "./AcquisitionColours";
import type { AdminFilter } from "./adminFilter";
import { type FarmlandBlock, fetchBlocks } from "./insightApi";

const ROMAN = ["I", "II", "III", "IV", "V"];
const whole = new Intl.NumberFormat("cs-CZ");
const hectares = new Intl.NumberFormat("cs-CZ", { maximumFractionDigits: 1 });

interface AdminMapToolsProps {
  map: MapLibreMap;
  filter: AdminFilter;
  onChange: (filter: AdminFilter) => void;
  /** Starts selecting parcels for a kampaň, missing while parcels are being selected. */
  onSelect: (() => void) | undefined;
}

/**
 * Colouring by stav výkupu, the selection of parcels, the admin filters by základní cena podle BPEJ, BPEJ and třída ochrany, and the finder of
 * blocks of contiguous farmland. Matching parcels stay bright, blocks get an outline.
 */
export default function AdminMapTools({ map, filter, onChange, onSelect }: AdminMapToolsProps) {
  const [open, setOpen] = useState(false);
  const panel = useId();
  const toggle = useCallback(() => setOpen((shown) => !shown), []);

  const changePrice = useCallback(
    (event: ChangeEvent<HTMLInputElement>) => {
      const value = event.currentTarget.valueAsNumber;
      onChange({ ...filter, minPrice: Number.isNaN(value) ? null : value });
    },
    [filter, onChange],
  );
  const changeBpej = useCallback(
    (event: ChangeEvent<HTMLInputElement>) =>
      onChange({ ...filter, bpej: event.currentTarget.value.replaceAll(/\D/g, "").slice(0, 5) }),
    [filter, onChange],
  );
  const toggleClass = useCallback(
    (event: ChangeEvent<HTMLInputElement>) => {
      const value = Number(event.currentTarget.value);
      const classes = new Set(filter.classes);
      if (!classes.delete(value)) classes.add(value);
      onChange({ ...filter, classes });
    },
    [filter, onChange],
  );

  return (
    <div className="flex flex-col items-end gap-2">
      {open && (
        <section
          id={panel}
          aria-label="Nástroje admina"
          className="flex max-h-[60vh] w-72 flex-col gap-3 overflow-y-auto rounded-2xl bg-white p-3 text-sm shadow-lg"
        >
          <AcquisitionColours map={map} />
          <h2 className="font-semibold">Zvýraznit zemědělskou půdu</h2>
          <label className="flex flex-col gap-1">
            Základní cena podle BPEJ od (Kč)
            <input
              type="number"
              min={0}
              step={10_000}
              inputMode="numeric"
              value={filter.minPrice ?? ""}
              onChange={changePrice}
              className="min-h-11 rounded-lg border border-black/20 px-3"
            />
          </label>
          <label className="flex flex-col gap-1">
            BPEJ nebo jeho začátek
            <input
              type="text"
              inputMode="numeric"
              value={filter.bpej}
              onChange={changeBpej}
              placeholder="například 310"
              className="min-h-11 rounded-lg border border-black/20 px-3"
            />
          </label>
          <fieldset className="flex flex-wrap gap-x-3">
            <legend className="mb-1">Třída ochrany</legend>
            {ROMAN.map((label, index) => (
              <label key={label} className="flex min-h-11 items-center gap-1">
                <input
                  type="checkbox"
                  value={index + 1}
                  checked={filter.classes.has(index + 1)}
                  onChange={toggleClass}
                />
                {label}
              </label>
            ))}
          </fieldset>
          <BlockFinder map={map} />
        </section>
      )}
      {onSelect !== undefined && (
        <button
          type="button"
          onClick={onSelect}
          className="min-h-11 rounded-full bg-amber-100 px-4 font-medium shadow-lg"
        >
          Vybrat parcely
        </button>
      )}
      <button
        type="button"
        aria-expanded={open}
        aria-controls={panel}
        onClick={toggle}
        className="min-h-11 rounded-full bg-amber-100 px-4 font-medium shadow-lg"
      >
        Admin
      </button>
    </div>
  );
}

function BlockFinder({ map }: { map: MapLibreMap }) {
  const [hectaresWanted, setHectaresWanted] = useState(5);
  const [state, setState] = useState<FarmlandBlock[] | "loading" | "failed" | null>(null);

  const changeArea = useCallback(
    (event: ChangeEvent<HTMLInputElement>) => setHectaresWanted(event.currentTarget.valueAsNumber),
    [],
  );

  const find = useCallback(
    (event: FormEvent<HTMLFormElement>) => {
      event.preventDefault();
      setState("loading");
      fetchBlocks(Math.max(1, Math.round(hectaresWanted * 10_000))).then(
        (blocks) => {
          map.removeFeatureState({ source: "parcels", sourceLayer: "parcels" }, "block");
          for (const block of blocks) {
            for (const id of block.parcels) map.setFeatureState(parcelFeature(id), { block: true });
          }
          setState(blocks);
        },
        () => setState("failed"),
      );
    },
    [map, hectaresWanted],
  );

  const clear = useCallback(() => {
    map.removeFeatureState({ source: "parcels", sourceLayer: "parcels" }, "block");
    setState(null);
  }, [map]);

  return (
    <form onSubmit={find} className="flex flex-col gap-2 border-t border-black/10 pt-3">
      <h2 className="font-semibold">Souvislé bloky</h2>
      <p className="text-black/60">
        Sousedící parcely orné půdy, chmelnic, vinic, zahrad, sadů a trvalých travních porostů.
      </p>
      <label className="flex flex-col gap-1">
        Celkem alespoň (ha)
        <input
          type="number"
          min={0.1}
          step={0.1}
          value={Number.isNaN(hectaresWanted) ? "" : hectaresWanted}
          onChange={changeArea}
          className="min-h-11 rounded-lg border border-black/20 px-3"
        />
      </label>
      <div className="flex gap-2">
        <button
          type="submit"
          className="min-h-11 flex-1 rounded-full bg-ink px-4 font-medium text-paper"
        >
          Najít bloky
        </button>
        {Array.isArray(state) && (
          <button type="button" onClick={clear} className="min-h-11 rounded-full px-4 underline">
            Skrýt
          </button>
        )}
      </div>
      <output>
        {state === "loading" && "Hledám…"}
        {state === "failed" && "Bloky se nepodařilo najít."}
        {Array.isArray(state) &&
          (state.length === 0
            ? "Žádný blok tak velký není."
            : `Počet bloků ${whole.format(state.length)}, největší má ${hectares.format((state[0]?.area ?? 0) / 10_000)} ha.`)}
      </output>
    </form>
  );
}
