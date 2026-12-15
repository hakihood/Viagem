import type { Map as MapLibreMap } from "maplibre-gl";
import { type ChangeEvent, useCallback, useContext, useEffect, useState } from "react";
import {
  ACQUISITION_STATUSES,
  fetchParcelAcquisition,
  type ParcelAcquisition,
  setParcelAcquisition,
  statusName,
} from "./acquisition";
import { refreshAcquisition } from "./acquisitionLayer";
import { AdminContext } from "./AdminContext";
import { formatSubmittedAt } from "./format";

/** The stav výkupu of a parcel, which the admin sets here, and the history of its changes. */
export function AcquisitionSection({ parcelId, map }: { parcelId: number; map: MapLibreMap }) {
  const csrfToken = useContext(AdminContext);
  const [acquisition, setAcquisition] = useState<ParcelAcquisition | null>(null);
  const [problem, setProblem] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    const request = new AbortController();
    fetchParcelAcquisition(parcelId, request.signal).then(setAcquisition, () => {
      if (!request.signal.aborted) setProblem("Stav výkupu se nepodařilo načíst.");
    });
    return () => request.abort();
  }, [parcelId]);

  const change = useCallback(
    (event: ChangeEvent<HTMLSelectElement>) => {
      const { value } = event.currentTarget;
      const status = ACQUISITION_STATUSES.find((known) => known.status === value)?.status ?? null;
      setSaving(true);
      setProblem(null);
      setParcelAcquisition(parcelId, status, csrfToken ?? "")
        .then(
          (changed) => {
            setAcquisition(changed);
            // The stav is saved even when the map cannot show it at once.
            refreshAcquisition(map).catch(() => undefined);
          },
          () => setProblem("Stav výkupu se nepodařilo uložit."),
        )
        .finally(() => setSaving(false));
    },
    [parcelId, map, csrfToken],
  );

  return (
    <div className="flex flex-col gap-1">
      {acquisition !== null && (
        <>
          <label className="flex items-center justify-between gap-4">
            <span className="text-black/60">Stav výkupu</span>
            <select
              value={acquisition.status ?? ""}
              onChange={change}
              disabled={saving}
              className="min-h-11 rounded-lg border border-black/20 bg-white px-3"
            >
              <option value="">bez stavu</option>
              {ACQUISITION_STATUSES.map(({ status, name }) => (
                <option key={status} value={status}>
                  {name}
                </option>
              ))}
            </select>
          </label>
          {acquisition.history.length > 0 && (
            <details>
              <summary className="flex min-h-11 cursor-pointer items-center text-sm">
                Historie stavu
              </summary>
              <ol aria-label="Historie stavu výkupu" className="text-sm">
                {acquisition.history.map((entry) => (
                  <li
                    key={`${entry.changedAt} ${entry.status}`}
                    className="flex justify-between gap-4"
                  >
                    <span>{statusName(entry.status)}</span>
                    <span className="text-black/60">
                      {formatSubmittedAt(entry.changedAt)}, {entry.username}
                    </span>
                  </li>
                ))}
              </ol>
            </details>
          )}
        </>
      )}
      {problem !== null && <p role="alert">{problem}</p>}
    </div>
  );
}
