import { useCallback, useId, useState } from "react";
import { LAND_TYPES } from "./landTypes";

const ITEMS = LAND_TYPES.map(({ code, name, color }) => ({
  code,
  name,
  swatch: { backgroundColor: color },
}));

/** A button that shows which colour stands for which druh pozemku. */
export function Legend() {
  const [open, setOpen] = useState(false);
  const panel = useId();
  const toggle = useCallback(() => setOpen((shown) => !shown), []);

  return (
    <div className="flex flex-col items-end gap-2">
      {open && (
        <section
          id={panel}
          aria-label="Legenda"
          className="max-w-64 rounded-2xl bg-white p-3 text-sm shadow-lg"
        >
          <h2 className="mb-2 font-semibold">Druh pozemku</h2>
          <ul className="flex flex-col gap-1">
            {ITEMS.map(({ code, name, swatch }) => (
              <li key={code} className="flex items-center gap-2">
                <span
                  aria-hidden="true"
                  className="size-4 shrink-0 rounded-sm border border-black/10"
                  style={swatch}
                />
                {name}
              </li>
            ))}
          </ul>
        </section>
      )}
      <button
        type="button"
        aria-expanded={open}
        aria-controls={panel}
        onClick={toggle}
        className="min-h-11 rounded-full bg-white px-4 font-medium shadow-lg"
      >
        Legenda
      </button>
    </div>
  );
}
