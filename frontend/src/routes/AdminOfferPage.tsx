import type { Map as MapLibreMap } from "maplibre-gl";
import { useCallback, useEffect, useMemo, useState } from "react";
import { Link, useNavigate, useParams } from "react-router";
import { AdminContext } from "../admin/AdminContext";
import { deleteOfferAsAdmin, fetchOffer, type OfferDetail } from "../admin/api";
import { formatArea, formatPrice, formatSubmittedAt } from "../admin/format";
import { Totals } from "../admin/Totals";
import { AdminLinksFor } from "../admin/AdminLinks";
import { useAdminSession } from "../admin/useAdminSession";
import { MapShell } from "../map/MapShell";
import { MapView } from "../map/MapView";
import { showOfferParcels } from "../map/layers/parcels";
import type { ParcelChooser } from "../map/mapMode";
import { ParcelSheet } from "../parcels/ParcelSheet";
import { buttonClass } from "../ui/Button";

/**
 * One nabídka k prodeji for the admin: its parcels marked on the map and listed with
 * the stated podíl. A click on a parcel opens its detail, closing it returns here.
 */
export default function AdminOfferPage() {
  const { id } = useParams();
  const offerId = Number(id);
  const { session, reload } = useAdminSession();
  const [offer, setOffer] = useState<OfferDetail | null | "missing" | "failed">(null);
  const [map, setMap] = useState<MapLibreMap | null>(null);
  const [parcelId, setParcelId] = useState<number | null>(null);
  const closeParcel = useCallback(() => setParcelId(null), []);

  // Here a tap only ever opens the detail of a parcel.
  const chooser = useMemo<ParcelChooser>(
    () => ({
      choose: (parcel) => setParcelId(parcel.id),
      chooseNothing: closeParcel,
    }),
    [closeParcel],
  );

  const loggedIn = session?.username != null;

  useEffect(() => {
    if (!loggedIn) return;
    fetchOffer(offerId).then(
      (loaded) => setOffer(loaded ?? "missing"),
      () => setOffer("failed"),
    );
  }, [offerId, loggedIn]);

  useEffect(() => {
    if (map === null || offer === null || typeof offer === "string") return;
    showOfferParcels(
      map,
      offer.parcels.map((parcel) => parcel.id),
    );
    if (offer.bounds !== null) map.fitBounds(offer.bounds, { maxZoom: 17, padding: 48 });
  }, [map, offer]);

  if (session === null) return <p className="p-6">Načítám…</p>;
  if (!loggedIn) {
    return (
      <main className="p-6">
        <p>
          Nabídky vidí jen přihlášený admin.{" "}
          <Link to="/admin" className="underline">
            Přihlásit
          </Link>
        </p>
      </main>
    );
  }

  return (
    <main>
      <h1 className="sr-only">Nabídka k prodeji</h1>
      <AdminContext value={session.csrfToken}>
        <MapShell
          map={<MapView chooser={chooser} onReady={setMap} />}
          panel={
            parcelId !== null && map !== null ? (
              <ParcelSheet
                key={parcelId}
                parcelId={parcelId}
                map={map}
                zoomTo={false}
                onClose={closeParcel}
              />
            ) : (
              <OfferSheet offer={offer} csrfToken={session.csrfToken ?? ""} />
            )
          }
          panelKey={parcelId === null ? "offer" : `parcel-${parcelId}`}
          topRight={<AdminLinksFor session={session} reload={reload} />}
        />
      </AdminContext>
    </main>
  );
}

function OfferSheet({
  offer,
  csrfToken,
}: {
  offer: OfferDetail | null | "missing" | "failed";
  csrfToken: string;
}) {
  const navigate = useNavigate();
  const remove = useCallback(() => {
    if (offer === null || typeof offer === "string") return;
    // oxlint-disable-next-line no-alert
    if (!window.confirm("Smazat nabídku natrvalo?")) return;
    void deleteOfferAsAdmin(offer.id, csrfToken).then(() => navigate("/admin"));
  }, [offer, csrfToken, navigate]);

  if (offer === null) return <p>Načítám nabídku…</p>;
  if (offer === "missing") return <p>Tato nabídka neexistuje nebo už byla smazaná.</p>;
  if (offer === "failed") return <p>Nabídku se nepodařilo načíst.</p>;

  return (
    <article aria-label="Nabídka k prodeji" className="flex flex-col gap-3">
      <Link to="/admin" className={buttonClass("secondary", "self-start")}>
        Všechny nabídky
      </Link>
      <h2 className="text-xl font-semibold">{offer.name}</h2>
      <p className="text-sm">
        {formatSubmittedAt(offer.submittedAt)} ·{" "}
        {[offer.email, offer.phone].filter((value) => value !== null).join(", ")}
      </p>
      <ul aria-label="Nabízené parcely" className="flex flex-col gap-2">
        {offer.parcels.map((parcel) => (
          <li key={parcel.id} className="flex justify-between gap-4">
            <span>
              <span className="font-semibold">
                {parcel.number ?? `zrušená parcela ${parcel.id}`}
              </span>
              {parcel.cadastralArea !== null && (
                <span className="block text-sm">k. ú. {parcel.cadastralArea}</span>
              )}
            </span>
            <span className="text-right">
              <span className="block">{formatArea(parcel.area)}</span>
              <span className="block text-sm">
                {parcel.share === null ? "celá parcela" : `podíl ${parcel.share}`}
              </span>
              <span className="block text-sm">
                {parcel.basePrice === null
                  ? "z BPEJ nelze určit"
                  : `${formatPrice(parcel.basePrice)} podle BPEJ`}
              </span>
            </span>
          </li>
        ))}
      </ul>
      <Totals totals={offer.totals} />
      <p className="text-sm text-black/60">
        Ceny jsou za celé parcely, uvedený podíl se do nich nepočítá.
      </p>
      {offer.cancelled > 0 && (
        <p className="text-sm text-black/60">
          Některé parcely katastr mezitím zrušil (počet {offer.cancelled}), v součtech nejsou.
        </p>
      )}
      <p className="text-sm text-black/60">Souhlas ve verzi {offer.consentVersion}</p>
      <button type="button" onClick={remove} className={buttonClass("danger", "self-start")}>
        Smazat nabídku
      </button>
    </article>
  );
}
