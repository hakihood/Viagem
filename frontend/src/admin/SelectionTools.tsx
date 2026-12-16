import type { Map as MapLibreMap } from "maplibre-gl";
import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { parcelFeature } from "../map/layers/parcels";
import type { MapMode, MapModeStore } from "../map/mapMode";
import { exportParcels, fetchSelection, type Selection, TooManyParcels } from "./campaignApi";
import { drawLasso } from "./lasso";
import { addParcelFill, removeLayer } from "./parcelFill";
import { createParcelSelection, NOTHING, type ParcelSelection } from "./parcelSelection";
import { publishSelection, resetSelection, useSelectionView } from "./selectionState";
import { buttonClass } from "../ui/Button";

const PICKED = "parcels-picked";

interface SelectionToolsProps {
  map: MapLibreMap;
  csrfToken: string;
  mode: MapMode;
  store: MapModeStore;
}

/**
 * Owns the admin's selection while the admin looks at the map, and shows its tools at the
 * bottom of the screen. The selection panel reads the same state. Loaded only for the admin.
 */
export default function SelectionTools({ map, csrfToken, mode, store }: SelectionToolsProps) {
  const [selection, setSelection] = useState<Selection>(NOTHING);
  const [drawing, setDrawing] = useState(false);
  const [loading, setLoading] = useState(false);
  const [problem, setProblem] = useState<string | null>(null);
  const parcels = useRef<ParcelSelection | null>(null);
  const { registerCampaignPicks, startCampaignSelection, close } = store;
  const selecting = mode.kind === "campaignSelection";

  useEffect(() => {
    const picked = new Set<number>();
    const created = createParcelSelection({
      load: async (ids, lasso) => fetchSelection(ids, lasso, csrfToken),
      mark: (id, selected) => {
        if (selected) picked.add(id);
        else picked.delete(id);
        if (map.getLayer(PICKED) !== undefined)
          map.setFeatureState(parcelFeature(id), { picked: selected });
      },
      onChange: (next) => {
        setSelection(next);
        setLoading(false);
      },
      onProblem: (cause) =>
        setProblem(
          cause instanceof TooManyParcels
            ? "Najednou jde vybrat nejvýš 10 000 parcel. Zkuste menší laso."
            : "Výběr se nepodařilo načíst. Zkuste to prosím znovu.",
        ),
    });
    parcels.current = created;
    registerCampaignPicks({
      toggle: (id) => {
        setProblem(null);
        created.toggle(id);
      },
      // Chosen by search, which never removes a parcel.
      add: (id) => {
        setProblem(null);
        if (!picked.has(id)) created.toggle(id);
      },
    });
    addParcelFill(map, PICKED, {
      "fill-color": "#1d4ed8",
      "fill-opacity": ["case", ["boolean", ["feature-state", "picked"], false], 0.55, 0],
    });
    return () => {
      registerCampaignPicks(null);
      parcels.current = null;
      resetSelection();
      // The map is gone when the page is left while selecting.
      if (map.getLayer(PICKED) === undefined) return;
      removeLayer(map, PICKED);
      for (const id of picked) map.removeFeatureState(parcelFeature(id), "picked");
    };
  }, [map, csrfToken, registerCampaignPicks]);

  // Leaving the selection mode (panel closed) throws the selection away.
  const wasSelecting = useRef(false);
  useEffect(() => {
    if (wasSelecting.current && !selecting) {
      parcels.current?.clear();
      setDrawing(false);
      setLoading(false);
      setProblem(null);
    }
    wasSelecting.current = selecting;
  }, [selecting]);

  useEffect(() => {
    if (!drawing) return undefined;
    return drawLasso(map, (lasso) => {
      setDrawing(false);
      setProblem(null);
      setLoading(true);
      parcels.current?.addLasso(lasso);
    });
  }, [map, drawing]);

  const selectedCount = selection.count;
  const toggleLasso = useCallback(() => {
    // Turning the lasso off also clears the selection and closes its panel.
    if (drawing || selectedCount > 0) {
      setDrawing(false);
      setProblem(null);
      parcels.current?.clear();
      if (selecting) close();
      return;
    }
    // A lasso in browse starts the selection, like a tap does.
    startCampaignSelection();
    setDrawing(true);
  }, [drawing, selectedCount, selecting, startCampaignSelection, close]);
  const remove = useCallback((id: number) => {
    setProblem(null);
    parcels.current?.toggle(id);
  }, []);
  const save = useCallback(
    (format: "csv" | "geojson") => {
      exportParcels(format, selection.ids, csrfToken).catch(() =>
        setProblem("Soubor se nepodařilo stáhnout."),
      );
    },
    [selection, csrfToken],
  );
  const actions = useMemo(
    () => ({ toggleLasso, remove, save, setProblem }),
    [toggleLasso, remove, save],
  );

  useEffect(() => {
    publishSelection({ selection, drawing, loading, problem }, actions);
  }, [selection, drawing, loading, problem, actions]);

  return <Toolbar />;
}

/** A loop of rope with its tail, the lasso. */
function LassoIcon() {
  return (
    <svg
      viewBox="0 0 24 24"
      className="size-5"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.8"
      strokeLinecap="round"
      aria-hidden="true"
    >
      <ellipse cx="12" cy="9" rx="8" ry="5" />
      <path d="M8 13.5c-1 1.5-1 3 .5 4s2 2.5 1 4" />
    </svg>
  );
}

function Toolbar() {
  const { selection, drawing, actions } = useSelectionView();
  // The lasso stays on while there is a selection, so one button also clears it.
  const active = drawing || selection.count > 0;
  return (
    <button
      type="button"
      aria-pressed={active}
      aria-label={active ? "Vypnout laso a zrušit výběr" : undefined}
      onClick={actions.toggleLasso}
      className={buttonClass(
        active ? "primary" : "secondary",
        `border shadow-lg ${active ? "border-ink" : ""}`,
      )}
    >
      <LassoIcon />
      Laso
      <span
        aria-hidden="true"
        className={`overflow-hidden transition-all duration-200 ${active ? "max-w-4 opacity-100" : "-ml-2 max-w-0 opacity-0"}`}
      >
        ×
      </span>
    </button>
  );
}
