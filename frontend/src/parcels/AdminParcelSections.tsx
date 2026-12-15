import type { Map as MapLibreMap } from "maplibre-gl";
import { type ReactNode, useEffect, useState } from "react";
import { AcquisitionSection } from "../admin/AcquisitionSection";
import {
  type AdminParcel,
  type CadastreLookup,
  type CadastreStatus,
  fetchAdminParcel,
  fetchCadastre,
} from "../admin/insightApi";

const whole = new Intl.NumberFormat("cs-CZ");
const crowns = new Intl.NumberFormat("cs-CZ", {
  style: "currency",
  currency: "CZK",
  maximumFractionDigits: 0,
});
const pricePerMetre = new Intl.NumberFormat("cs-CZ", {
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
});
const hectares = new Intl.NumberFormat("cs-CZ", { maximumFractionDigits: 2 });
const dataDate = new Intl.DateTimeFormat("cs-CZ", {
  dateStyle: "medium",
  timeStyle: "short",
  timeZone: "Europe/Prague",
});

const ROMAN = ["I", "II", "III", "IV", "V"];

/** Types of řízení as the specification of the cadastre REST API names them (TypyRizeni). */
const PROCEEDINGS: Record<string, string> = {
  V: "Vklad",
  Z: "Záznam",
  PGP: "Potvrzení geometrického plánu",
  PD: "Podací deník",
  ZPV: "Pomocné řízení V",
};

const CADASTRE_NOTES: Record<Exclude<CadastreStatus, "found">, string> = {
  notConfigured:
    "Číslo LV a plomby se načítají z REST API katastru. Klíč k API tu není nastavený, údaje najdete v Nahlížení do KN.",
  notFound: "Katastr parcelu nenašel podle id ani podle parcelního čísla.",
  limitReached: "Denní limit volání API katastru je vyčerpaný. Údaje najdete v Nahlížení do KN.",
  keyRejected: "API katastru odmítlo klíč. Zkontrolujte proměnnou CADASTRE_API_KEY na serveru.",
  unavailable: "API katastru teď neodpovídá. Údaje najdete v Nahlížení do KN.",
};

function area(value: number): string {
  return `${whole.format(value)} m²`;
}

/**
 * What only the admin sees about a parcel (ADR 0004): stav výkupu, základní cena podle BPEJ, třída
 * ochrany, list vlastnictví and plomby from the cadastre, and the uživatelé půdy.
 */
export default function AdminParcelSections({
  parcelId,
  map,
}: {
  parcelId: number;
  map: MapLibreMap;
}) {
  const [parcel, setParcel] = useState<AdminParcel | "failed" | null>(null);
  const [cadastre, setCadastre] = useState<CadastreLookup | "failed" | null>(null);

  useEffect(() => {
    const request = new AbortController();
    fetchAdminParcel(parcelId, request.signal).then(setParcel, () => {
      if (!request.signal.aborted) setParcel("failed");
    });
    fetchCadastre(parcelId, request.signal).then(setCadastre, () => {
      if (!request.signal.aborted) setCadastre("failed");
    });
    return () => request.abort();
  }, [parcelId]);

  return (
    <section aria-label="Pro admina" className="flex flex-col gap-3 rounded-xl bg-amber-50 p-3">
      <h3 className="text-sm font-semibold tracking-wide text-black/60 uppercase">Pro admina</h3>
      <AcquisitionSection parcelId={parcelId} map={map} />
      {parcel === null && <output>Načítám cenu a třídu ochrany…</output>}
      {parcel === "failed" && <p>Cenu a třídu ochrany se nepodařilo načíst.</p>}
      {typeof parcel === "object" && parcel !== null && <Valuation valuation={parcel.valuation} />}
      <Cadastre lookup={cadastre} />
      {typeof parcel === "object" && parcel !== null && parcel.lpis.length > 0 && (
        <LandUsers blocks={parcel.lpis} />
      )}
    </section>
  );
}

function Valuation({ valuation }: { valuation: AdminParcel["valuation"] }) {
  const classes = valuation.protectionClasses.map((value) => ROMAN[value - 1]).join(", ");
  return (
    <>
      <Row label="Základní cena podle BPEJ">
        {valuation.basePrice === null ? (
          <>
            <strong>z BPEJ nelze určit</strong>
            <span className="block text-sm text-black/60">
              {valuation.notDeterminable === "landType"
                ? "Podle BPEJ se oceňuje jen orná půda, chmelnice, vinice, zahrada, ovocný sad a trvalý travní porost."
                : "Parcela nemá bonitovaný díl s cenou."}
            </span>
          </>
        ) : (
          <strong className="text-xl">{crowns.format(valuation.basePrice)}</strong>
        )}
      </Row>
      {valuation.basePrice !== null && (
        <p className="text-sm text-black/60">
          Podle § 6 odst. 1 až 3 vyhlášky č. 441/2013 Sb. Bez přirážek a srážek podle přílohy 5.
          Předpokládá, že územní plán ponechá pozemek zemědělský.
          {valuation.uncoveredArea > 0 &&
            ` Cena je jen za část parcely, ${area(valuation.uncoveredArea)} nemá bonitovaný díl s cenou.`}
        </p>
      )}
      <Row label="Třída ochrany">{classes === "" ? "není" : classes}</Row>
      {valuation.parts.length > 0 && (
        <table className="w-full text-sm">
          <caption className="text-left text-black/60">Bonitované díly</caption>
          <thead>
            <tr className="text-left text-black/60">
              <th className="font-normal">BPEJ</th>
              <th className="font-normal">Třída</th>
              <th className="text-right font-normal">Výměra</th>
              <th className="text-right font-normal">Kč/m²</th>
              <th className="text-right font-normal">Cena</th>
            </tr>
          </thead>
          <tbody>
            {valuation.parts.map((part) => (
              <tr key={`${part.code} ${part.area}`}>
                <td>{part.code}</td>
                <td>{part.protectionClass === null ? "" : ROMAN[part.protectionClass - 1]}</td>
                <td className="text-right">{area(part.area)}</td>
                <td className="text-right">
                  {part.price === null ? "" : pricePerMetre.format(part.price)}
                </td>
                <td className="text-right">
                  {part.value === null ? "" : crowns.format(part.value)}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </>
  );
}

function Cadastre({ lookup }: { lookup: CadastreLookup | "failed" | null }) {
  if (lookup === null) return <output>Načítám údaje z katastru…</output>;
  if (lookup === "failed") return <p>{CADASTRE_NOTES.unavailable}</p>;
  if (lookup.status !== "found") return <p className="text-sm">{CADASTRE_NOTES[lookup.status]}</p>;

  return (
    <>
      <Row label="List vlastnictví">
        {lookup.ownershipSheet === null ? "neuveden" : lookup.ownershipSheet}
      </Row>
      <Row label="Plomby">
        {lookup.plombs.length === 0 ? (
          "žádné"
        ) : (
          <ul>
            {lookup.plombs.map((plomb) => (
              <li key={`${plomb.type} ${plomb.number} ${plomb.year} ${plomb.office}`}>
                {PROCEEDINGS[plomb.type] ?? plomb.type} {plomb.number}/{plomb.year}, pracoviště{" "}
                {plomb.office}
              </li>
            ))}
          </ul>
        )}
      </Row>
      <p className="text-sm text-black/60">
        Z REST API katastru
        {lookup.dataAsOf !== null && `, stav k ${dataDate.format(new Date(lookup.dataAsOf))}`}.
        {lookup.callsMade !== null &&
          (lookup.callLimit === null
            ? ` Klíč v aktuálním období použil ${whole.format(lookup.callsMade)} volání.`
            : ` Zbývá ${whole.format(Math.max(0, lookup.callLimit - lookup.callsMade))} z ${whole.format(lookup.callLimit)} volání.`)}
      </p>
    </>
  );
}

function LandUsers({ blocks }: { blocks: AdminParcel["lpis"] }) {
  return (
    <div>
      <h4 className="text-sm text-black/60">Uživatelé půdy podle LPIS</h4>
      <ul>
        {blocks.map((block) => (
          <li key={block.block}>
            díl {block.block}, {block.culture}, {area(block.area)}
            <span className="block text-sm text-black/60">
              {block.landUser === null
                ? "uživatel půdy neuveden"
                : `uživatel půdy ${block.landUser}, v okrese hospodaří na ${hectares.format(block.landUserArea ?? 0)} ha`}
            </span>
          </li>
        ))}
      </ul>
    </div>
  );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div className="flex items-start justify-between gap-4">
      <span className="text-black/60">{label}</span>
      <span className="text-right">{children}</span>
    </div>
  );
}
