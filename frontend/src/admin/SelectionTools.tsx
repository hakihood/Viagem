import type { Map as MapLibreMap } from "maplibre-gl";
import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { parcelFeature } from "../map/layers/parcels";
import type { MapMode, MapModeStore } from "../map/mapMode";
import { exportParcels, fetchSelection, type Selection, TooManyParcels } from "./campaignApi";
import { drawLasso } from "./lasso";
import { addParcelFill, removeLayer } from "./parcelFill";
import { createParcelSelection, NOTHING, type ParcelSelection } from "./parcelSelection";
import { publishSelection, resetSelection, useSelectionView } from "./selectionState";

const PICKED = "parcels-picked";

const pillClass =
  "flex min-h-11 cursor-pointer items-center justify-center rounded-full border border-black/20 px-4 hover:bg-black/5 disabled:cursor-default disabled:opacity-40 disabled:hover:bg-transparent aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-paper aria-pressed:hover:bg-ink/85";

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
  const { registerCampaignPicks, startCampaignSelection } = store;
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
    // Turning the lasso off also clears the selection.
    if (drawing || selectedCount > 0) {
      setDrawing(false);
      setProblem(null);
      parcels.current?.clear();
      return;
    }
    // A lasso in browse starts the selection, like a tap does.
    startCampaignSelection();
    setDrawing(true);
  }, [drawing, selectedCount, startCampaignSelection]);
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

function Toolbar() {
  const { selection, drawing, actions } = useSelectionView();
  const empty = selection.count === 0;
  // The lasso stays on while there is a selection, so one button also clears it.
  const active = drawing || !empty;
  const saveCsv = useCallback(() => actions.save("csv"), [actions]);
  const saveGeoJson = useCallback(() => actions.save("geojson"), [actions]);
  return (
    <div
      role="toolbar"
      aria-label="Nástroje výběru"
      className="flex flex-wrap justify-center gap-2 rounded-2xl bg-white p-2 shadow-lg"
    >
      <button
        type="button"
        aria-pressed={active}
        aria-label={active ? "Vypnout laso a zrušit výběr" : undefined}
        onClick={actions.toggleLasso}
        className={`${pillClass} gap-2`}
      >
        Laso
        <span aria-hidden="true" className={active ? "" : "invisible"}>
          ×
        </span>
      </button>
      <button type="button" onClick={saveCsv} disabled={empty} className={pillClass}>
        CSV
      </button>
      <button type="button" onClick={saveGeoJson} disabled={empty} className={pillClass}>
        GeoJSON
      </button>
    </div>
  );
}
