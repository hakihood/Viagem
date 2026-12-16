import type { Map as MapLibreMap } from "maplibre-gl";
import { useCallback, useEffect, useRef, useState } from "react";
import { useNavigate } from "react-router";
import type { CampaignPicks } from "../map/mapMode";
import { parcelFeature } from "../map/layers/parcels";
import { PanelHeader } from "../map/PanelParts";
import {
  createCampaign,
  exportParcels,
  fetchSelection,
  type Selection,
  TooManyParcels,
} from "./campaignApi";
import { formatParcelCount } from "./format";
import { drawLasso } from "./lasso";
import { addParcelFill, removeLayer } from "./parcelFill";
import { createParcelSelection, NOTHING, type ParcelSelection } from "./parcelSelection";
import { ParcelList, Totals } from "./Totals";

const PICKED = "parcels-picked";

const secondaryClass =
  "flex min-h-11 cursor-pointer items-center justify-center rounded-full border border-black/20 px-4 hover:bg-black/5 disabled:cursor-default disabled:opacity-40 disabled:hover:bg-transparent";

interface SelectionPanelProps {
  map: MapLibreMap;
  csrfToken: string;
  /** Takes the parcels the map mode chooses while the panel is open. Must keep its identity. */
  onPick: (picks: CampaignPicks | null) => void;
  onClose: () => void;
}

/**
 * The admin selects parcels by click or lasso, sees their totals and makes a kampaň of them
 * or exports them. Loaded only when the admin starts selecting.
 */
export default function SelectionPanel({ map, csrfToken, onPick, onClose }: SelectionPanelProps) {
  const navigate = useNavigate();
  const [selection, setSelection] = useState<Selection>(NOTHING);
  const [drawing, setDrawing] = useState(false);
  const [loading, setLoading] = useState(false);
  const [problem, setProblem] = useState<string | null>(null);
  const parcels = useRef<ParcelSelection | null>(null);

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
    onPick({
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
      onPick(null);
      parcels.current = null;
      // The map is gone when the page is left while selecting.
      if (map.getLayer(PICKED) === undefined) return;
      removeLayer(map, PICKED);
      for (const id of picked) map.removeFeatureState(parcelFeature(id), "picked");
    };
  }, [map, csrfToken, onPick]);

  useEffect(() => {
    if (!drawing) return undefined;
    return drawLasso(map, (lasso) => {
      setDrawing(false);
      setProblem(null);
      setLoading(true);
      parcels.current?.addLasso(lasso);
    });
  }, [map, drawing]);

  const toggleLasso = useCallback(() => setDrawing((on) => !on), []);
  const clear = useCallback(() => parcels.current?.clear(), []);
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
  const saveCsv = useCallback(() => save("csv"), [save]);
  const saveGeoJson = useCallback(() => save("geojson"), [save]);
  const makeCampaign = useCallback(() => {
    createCampaign(selection.ids, csrfToken).then(
      (id) => navigate(`/admin/kampane/${id}`),
      () => setProblem("Kampaň se nepodařilo vytvořit."),
    );
  }, [selection, csrfToken, navigate]);

  const empty = selection.count === 0;

  return (
    <article aria-label="Výběr parcel" className="flex flex-col gap-3">
      <PanelHeader
        title={empty ? "Výběr parcel" : `Vybráno ${formatParcelCount(selection.count)}`}
        closeLabel="Zavřít výběr"
        onClose={onClose}
      >
        <p className="text-sm text-black/60">
          {drawing
            ? "Tahem po mapě obkružte parcely. Vyberou se ty, jejichž číslo leží uvnitř."
            : "Přibližte mapu a klepnutím parcelu vyberte nebo odeberte. Víc parcel najednou vybere laso."}
        </p>
      </PanelHeader>
      <div className="flex flex-wrap gap-2">
        <button
          type="button"
          aria-pressed={drawing}
          onClick={toggleLasso}
          className={`${secondaryClass} aria-pressed:bg-blue-700 aria-pressed:text-white`}
        >
          Laso
        </button>
        <button type="button" onClick={clear} disabled={empty} className={secondaryClass}>
          Zrušit výběr
        </button>
        <button type="button" onClick={saveCsv} disabled={empty} className={secondaryClass}>
          CSV
        </button>
        <button type="button" onClick={saveGeoJson} disabled={empty} className={secondaryClass}>
          GeoJSON
        </button>
      </div>
      {loading && <output>Hledám parcely v lasu…</output>}
      {problem !== null && <p role="alert">{problem}</p>}
      {!empty && (
        <>
          <Totals totals={selection} />
          <button
            type="button"
            onClick={makeCampaign}
            className="flex min-h-11 cursor-pointer items-center justify-center rounded-full bg-ink px-6 font-medium text-paper hover:bg-ink/85"
          >
            Vytvořit kampaň
          </button>
          {/* Folded, so the sheet leaves room on the map for more clicks. */}
          <details>
            <summary className="flex min-h-11 cursor-pointer items-center hover:text-black/70">
              Seznam parcel
            </summary>
            <ParcelList parcels={selection.parcels} count={selection.count} onRemove={remove} />
          </details>
        </>
      )}
    </article>
  );
}
