import { useCallback } from "react";
import { useNavigate } from "react-router";
import { PanelHeader } from "../map/PanelParts";
import { createCampaign } from "./campaignApi";
import { formatParcelCount } from "./format";
import { useSelectionView } from "./selectionState";
import { ParcelList, Totals } from "./Totals";
import { buttonClass } from "../ui/Button";

interface SelectionPanelProps {
  csrfToken: string;
  onClose: () => void;
}

/**
 * The admin selects parcels by click or lasso, sees their totals and makes a kampaň of them
 * or exports them. Loaded only when the admin starts selecting.
 */
export default function SelectionPanel({ csrfToken, onClose }: SelectionPanelProps) {
  const navigate = useNavigate();
  const { selection, drawing, loading, problem, actions } = useSelectionView();
  const { remove, save, setProblem } = actions;
  const makeCampaign = useCallback(() => {
    createCampaign(selection.ids, csrfToken).then(
      (id) => navigate(`/admin/kampane/${id}`),
      () => setProblem("Kampaň se nepodařilo vytvořit."),
    );
  }, [selection, csrfToken, navigate, setProblem]);

  const saveCsv = useCallback(() => save("csv"), [save]);
  const saveGeoJson = useCallback(() => save("geojson"), [save]);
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
      {loading && <output>Hledám parcely v lasu…</output>}
      {problem !== null && <p role="alert">{problem}</p>}
      {!empty && (
        <>
          <Totals totals={selection} />
          <button type="button" onClick={makeCampaign} className={buttonClass("primary")}>
            Vytvořit kampaň
          </button>
          {/* Folded, so the sheet leaves room on the map for more clicks. */}
          <details>
            <summary className="flex min-h-11 cursor-pointer items-center hover:text-black/70">
              Seznam parcel
            </summary>
            <ParcelList parcels={selection.parcels} count={selection.count} onRemove={remove} />
          </details>
          <section aria-labelledby="save-as" className="flex flex-col gap-2">
            <h3 id="save-as" className="text-sm text-black/60">
              Uložit jako
            </h3>
            <div className="flex gap-2">
              <button type="button" onClick={saveCsv} className={buttonClass()}>
                CSV
              </button>
              <button type="button" onClick={saveGeoJson} className={buttonClass()}>
                GeoJSON
              </button>
            </div>
          </section>
        </>
      )}
    </article>
  );
}
