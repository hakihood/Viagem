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
    <div className="flex flex-col">
      <button
        type="button"
        aria-expanded={open}
        aria-controls={panel}
        onClick={toggle}
        className="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-lg px-3 font-medium hover:bg-black/5"
      >
        Legenda
        <span aria-hidden="true">{open ? "−" : "+"}</span>
      </button>
      {open && (
        <ul id={panel} aria-label="Druh pozemku" className="flex flex-col gap-1 px-3 pb-2 text-sm">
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
      )}
    </div>
  );
}
