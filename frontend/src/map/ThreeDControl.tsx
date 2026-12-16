import type { ExpressionSpecification, Map as MapLibreMap } from "maplibre-gl";
import { type ChangeEvent, useCallback, useEffect, useState } from "react";
import { HEIGHTS_FROM_ZOOM, type ParcelHeights, TERRAIN_EXAGGERATION } from "./threeDChoice";

const factor = new Intl.NumberFormat("cs-CZ").format(TERRAIN_EXAGGERATION);

const CHOICES: readonly { value: ParcelHeights; label: string; adminOnly?: boolean }[] = [
  { value: "none", label: "Jen terén" },
  { value: "area", label: "Podle výměry" },
  { value: "price", label: "Podle základní ceny z BPEJ", adminOnly: true },
];

function isParcelHeights(value: string): value is ParcelHeights {
  return CHOICES.some((choice) => choice.value === value);
}

interface ThreeDControlProps {
  map: MapLibreMap;
  /** The parcels that pass the filters, null for all. Only they are raised. */
  match: ExpressionSpecification | null;
  admin: boolean;
  /** Told whether the parcels are raised by their price, which needs the prices loaded. */
  onPriceHeights: (raised: boolean) => void;
}

/** The 3D button, and while 3D is on the choice of what raises the parcels. */
export function ThreeDControl({ map, match, admin, onPriceHeights }: ThreeDControlProps) {
  const [on, setOn] = useState(false);
  const [chosen, setChosen] = useState<ParcelHeights>("area");
  const toggle = useCallback(() => setOn((current) => !current), []);
  const change = useCallback((event: ChangeEvent<HTMLInputElement>) => {
    const { value } = event.currentTarget;
    if (isParcelHeights(value)) setChosen(value);
  }, []);
  // After a logout the prices are gone, so is the choice of them.
  const heights = chosen === "price" && !admin ? "area" : chosen;

  const priceHeights = on && heights === "price";
  useEffect(() => {
    onPriceHeights(priceHeights);
    return () => onPriceHeights(false);
  }, [priceHeights, onPriceHeights]);

  // The 3D view and all it adds to the map exist only between turning it on and off.
  const [view, setView] = useState<typeof import("./threeD") | null>(null);
  useEffect(() => {
    if (!on) return undefined;
    let current = true;
    let entered: typeof import("./threeD") | null = null;
    import("./threeD").then(
      (module) => {
        if (!current) return;
        entered = module;
        module.enterThreeD(map);
        setView(module);
      },
      () => setOn(false),
    );
    return () => {
      current = false;
      setView(null);
      // The map may be gone already, when the visitor leaves the page in 3D.
      if (entered !== null && map.style !== undefined) entered.leaveThreeD(map);
    };
  }, [map, on]);

  useEffect(() => {
    view?.showHeights(map, heights, match);
  }, [map, view, heights, match]);

  const closeEnough = useCloseEnough(map);

  return (
    <div className="flex flex-col items-end gap-2">
      {on && (
        <section aria-label="Pohled 3D" className="w-64 rounded-2xl bg-white p-3 text-sm shadow-lg">
          <fieldset>
            <legend className="font-semibold">Výška parcel</legend>
            {CHOICES.filter(({ adminOnly }) => admin || adminOnly !== true).map(
              ({ value, label }) => (
                <label key={value} className="flex min-h-11 items-center gap-2">
                  <input
                    type="radio"
                    name="parcel-heights"
                    value={value}
                    checked={heights === value}
                    onChange={change}
                  />
                  {label}
                </label>
              ),
            )}
          </fieldset>
          <p className="text-black/70">
            {heights === "none"
              ? `Výšky terénu jsou ${factor}× zvětšené.`
              : closeEnough
                ? "Čtyřikrát větší výměra nebo základní cena znamená dvakrát vyšší parcelu. Není to výška stavby."
                : "Parcely se zvednou, až mapu víc přiblížíte."}
          </p>
        </section>
      )}
      <button
        type="button"
        aria-pressed={on}
        onClick={toggle}
        className="min-h-11 min-w-11 rounded-full bg-white px-4 font-medium shadow-lg aria-pressed:bg-ink aria-pressed:text-paper"
      >
        3D
      </button>
    </div>
  );
}

/** Whether the map is close enough for raised parcels. Renders again only when that changes. */
function useCloseEnough(map: MapLibreMap): boolean {
  const [closeEnough, setCloseEnough] = useState(() => map.getZoom() >= HEIGHTS_FROM_ZOOM);
  useEffect(() => {
    const update = () => setCloseEnough(map.getZoom() >= HEIGHTS_FROM_ZOOM);
    map.on("zoomend", update);
    return () => {
      map.off("zoomend", update);
    };
  }, [map]);
  return closeEnough;
}
