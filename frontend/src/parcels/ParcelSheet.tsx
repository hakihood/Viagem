import type { Map as MapLibreMap } from "maplibre-gl";
import {
  lazy,
  type ReactNode,
  Suspense,
  type SyntheticEvent,
  useCallback,
  useContext,
  useEffect,
  useState,
} from "react";
import { AdminContext } from "../admin/AdminContext";
import { SceneBoundary } from "../terrain/SceneBoundary";
import { fetchParcel, type ParcelDetail, type ProtectedAreaKind } from "./api";
import { selectParcel } from "./selection";

// Only the admin downloads the admin part.
const AdminParcelSections = lazy(async () => import("./AdminParcelSections"));
// three.js loads only when a visitor opens the preview.
const ParcelPreview = lazy(async () => import("./preview/ParcelPreview"));

const squareMetres = new Intl.NumberFormat("cs-CZ");

/** The names of the feature types of the WFS of AOPK ČR. */
const PROTECTED_AREA_KINDS: Record<ProtectedAreaKind, string> = {
  vzchu: "velkoplošné zvláště chráněné území",
  mzchu: "maloplošné zvláště chráněné území",
  evl: "evropsky významná lokalita",
  po: "ptačí oblast",
};

function formatArea(area: number): string {
  return `${squareMetres.format(area)} m²`;
}

interface ParcelSheetProps {
  parcelId: number;
  map: MapLibreMap;
  /** Zooms the map to the parcel once its detail arrives. */
  zoomTo: boolean;
  onClose: () => void;
}

/**
 * The detail of one parcel in the bottom sheet: the three facts first, the rest folded.
 * While it is open, the parcel is selected on the map and in the URL.
 */
export function ParcelSheet({ parcelId, map, zoomTo, onClose }: ParcelSheetProps) {
  const [state, setState] = useState<
    { parcelId: number; detail: ParcelDetail } | { parcelId: number; failed: true } | null
  >(null);

  useEffect(() => {
    selectParcel(map, parcelId);
    return () => selectParcel(map, null);
  }, [map, parcelId]);

  useEffect(() => {
    const request = new AbortController();
    fetchParcel(parcelId, request.signal).then(
      (detail) => {
        setState({ parcelId, detail });
        if (zoomTo) map.fitBounds(detail.bounds, { maxZoom: 18, padding: 48 });
      },
      () => {
        if (!request.signal.aborted) setState({ parcelId, failed: true });
      },
    );
    return () => request.abort();
  }, [map, parcelId, zoomTo]);

  const current = state?.parcelId === parcelId ? state : null;
  const admin = useContext(AdminContext) !== null;

  return (
    <article aria-label="Detail parcely" className="flex flex-col gap-4">
      <div className="flex items-start justify-between gap-2">
        {current !== null && "detail" in current ? (
          <Facts detail={current.detail} />
        ) : (
          <output className="py-3">
            {current === null ? "Načítám parcelu…" : "Parcelu se nepodařilo načíst."}
          </output>
        )}
        <button
          type="button"
          onClick={onClose}
          aria-label="Zavřít detail"
          className="flex size-11 shrink-0 items-center justify-center rounded-full text-2xl hover:bg-black/5"
        >
          ×
        </button>
      </div>
      {current !== null && "detail" in current && admin && (
        <Suspense fallback={<output>Načítám údaje pro admina…</output>}>
          <AdminParcelSections parcelId={parcelId} map={map} />
        </Suspense>
      )}
      {current !== null && "detail" in current && <Details detail={current.detail} />}
    </article>
  );
}

function Facts({ detail }: { detail: ParcelDetail }) {
  return (
    <dl className="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-3">
      <Fact label="Parcelní číslo">
        <h2 className="inline">{detail.number}</h2>
        <span className="block text-base font-normal">k. ú. {detail.cadastralArea.name}</span>
      </Fact>
      <Fact label="Výměra">{formatArea(detail.area)}</Fact>
      <Fact label="Druh pozemku">{detail.landType.name}</Fact>
    </dl>
  );
}

function Fact({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div>
      <dt className="text-sm text-black/60">{label}</dt>
      <dd className="text-2xl font-semibold">{children}</dd>
    </div>
  );
}

function Details({ detail }: { detail: ParcelDetail }) {
  return (
    <>
      <div className="flex flex-col gap-1">
        <a
          href={detail.cadastre.url}
          target="_blank"
          rel="noopener noreferrer"
          className="flex min-h-11 items-center justify-center rounded-full bg-ink px-6 font-medium text-paper"
        >
          Otevřít v Nahlížení do katastru
        </a>
        <a
          href={detail.cadastre.fallbackUrl}
          target="_blank"
          rel="noopener noreferrer"
          className="flex min-h-11 items-center justify-center text-sm underline"
        >
          Když Nahlížení nefunguje, parcela v RÚIAN
        </a>
      </div>
      <Preview parcelId={detail.id} landType={detail.landType.code} />
      <Section title="Způsob využití">
        <p>{detail.landUse?.name ?? "V RÚIAN není uveden."}</p>
      </Section>
      <Section title="Způsob ochrany">
        {detail.protections.length === 0 ? (
          <p>V RÚIAN není uveden žádný.</p>
        ) : (
          <ul className="list-disc pl-5">
            {detail.protections.map((protection) => (
              <li key={protection.code}>{protection.name}</li>
            ))}
          </ul>
        )}
      </Section>
      <Section title="BPEJ">
        {detail.bpej.length === 0 ? (
          <p>V RÚIAN nemá parcela žádný bonitovaný díl.</p>
        ) : (
          <ul>
            {detail.bpej.map((part) => (
              <li key={part.code} className="flex justify-between gap-4">
                <span>{part.code}</span>
                <span>{formatArea(part.area)}</span>
              </li>
            ))}
          </ul>
        )}
      </Section>
      {detail.lpis.length > 0 && (
        <Section title="LPIS">
          <ul>
            {detail.lpis.map((block) => (
              <li key={block.block} className="flex justify-between gap-4">
                <span>
                  {block.culture}
                  <span className="block text-sm text-black/60">díl {block.block}</span>
                </span>
                <span>{formatArea(block.area)}</span>
              </li>
            ))}
          </ul>
          <p className="mt-1 text-sm text-black/60">Výměra je část parcely v dílu půdního bloku.</p>
        </Section>
      )}
      {detail.floodZones.length > 0 && (
        <Section title="Záplavové území Q100">
          <ul>
            {detail.floodZones.map((zone) => (
              <li key={zone.stream} className="flex justify-between gap-4">
                <span>{zone.stream}</span>
                <span>{formatArea(zone.area)}</span>
              </li>
            ))}
          </ul>
          <p className="mt-1 text-sm text-black/60">
            Výměra je část parcely v záplavovém území. Hranice jsou podle zdroje jen orientační.
          </p>
        </Section>
      )}
      {detail.protectedAreas.length > 0 && (
        <Section title="Chráněné území">
          <ul>
            {detail.protectedAreas.map((area) => (
              <li key={`${area.kind} ${area.name}`} className="flex justify-between gap-4">
                <span>
                  {area.category} {area.name}
                  <span className="block text-sm text-black/60">
                    {PROTECTED_AREA_KINDS[area.kind]}
                  </span>
                </span>
                <span>{formatArea(area.area)}</span>
              </li>
            ))}
          </ul>
        </Section>
      )}
    </>
  );
}

/** The 3D preview, folded. It exists only while open, so closing it frees its WebGL context. */
function Preview({ parcelId, landType }: { parcelId: number; landType: number }) {
  const [open, setOpen] = useState(false);
  const toggled = useCallback(
    (event: SyntheticEvent<HTMLDetailsElement>) => setOpen(event.currentTarget.open),
    [],
  );
  return (
    <details onToggle={toggled} className="border-t border-black/10">
      <summary className="flex min-h-11 cursor-pointer items-center font-medium">3D náhled</summary>
      {open && (
        <div className="pb-3">
          <SceneBoundary fallback={<output>3D náhled v tomto prohlížeči nejde zobrazit.</output>}>
            <Suspense fallback={<output>Načítám terén…</output>}>
              <ParcelPreview parcelId={parcelId} landType={landType} />
            </Suspense>
          </SceneBoundary>
        </div>
      )}
    </details>
  );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <details className="border-t border-black/10">
      <summary className="flex min-h-11 cursor-pointer items-center font-medium">{title}</summary>
      <div className="pb-3">{children}</div>
    </details>
  );
}
