import { useCallback } from "react";
import type { Map as MapLibreMap } from "maplibre-gl";

const BUTTON =
  "flex size-11 items-center justify-center bg-white text-ink shadow-lg first:rounded-l-xl last:rounded-r-xl hover:bg-black/5";

/** Magnifier buttons, plus and minus, for those who do not pinch or scroll. */
export function ZoomControl({ map }: { map: MapLibreMap }) {
  const zoomIn = useCallback(() => map.zoomIn(), [map]);
  const zoomOut = useCallback(() => map.zoomOut(), [map]);
  return (
    <div className="flex gap-px">
      <button type="button" aria-label="Přiblížit" onClick={zoomIn} className={BUTTON}>
        <Magnifier sign="plus" />
      </button>
      <button type="button" aria-label="Oddálit" onClick={zoomOut} className={BUTTON}>
        <Magnifier sign="minus" />
      </button>
    </div>
  );
}

function Magnifier({ sign }: { sign: "plus" | "minus" }) {
  return (
    <svg
      viewBox="0 0 24 24"
      className="size-6"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.8"
      strokeLinecap="round"
      aria-hidden="true"
    >
      <circle cx="10.5" cy="10.5" r="6.5" />
      <path d="M15.5 15.5 21 21" />
      <path d={sign === "plus" ? "M7.5 10.5h6M10.5 7.5v6" : "M7.5 10.5h6"} />
    </svg>
  );
}
