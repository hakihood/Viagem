import type { Map as MapLibreMap } from "maplibre-gl";
import { useCallback, useEffect, useState } from "react";
import { ACQUISITION_STATUSES } from "./acquisition";
import { hideAcquisition, showAcquisition } from "./acquisitionLayer";

const ITEMS = ACQUISITION_STATUSES.map(({ status, name, color }) => ({
  status,
  name,
  swatch: { backgroundColor: color },
}));

/** Turns colouring the map by stav výkupu on, with its legend. Off by default. */
export function AcquisitionColours({ map }: { map: MapLibreMap }) {
  const [on, setOn] = useState(false);
  const [failed, setFailed] = useState(false);
  const toggle = useCallback(() => {
    setFailed(false);
    setOn((current) => !current);
  }, []);

  useEffect(() => {
    if (!on) return undefined;
    showAcquisition(map).catch(() => setFailed(true));
    return () => hideAcquisition(map);
  }, [map, on]);

  return (
    <div className="flex flex-col gap-1 border-b border-black/10 pb-3">
      <label className="flex min-h-11 items-center gap-2 font-semibold">
        <input type="checkbox" checked={on} onChange={toggle} />
        Barvit podle stavu výkupu
      </label>
      {failed && <p>Stavy výkupu se nepodařilo načíst.</p>}
      {on && (
        <ul aria-label="Barvy stavů výkupu" className="grid grid-cols-2 gap-1">
          {ITEMS.map(({ status, name, swatch }) => (
            <li key={status} className="flex items-center gap-2">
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
