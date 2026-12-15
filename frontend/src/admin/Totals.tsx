import { formatArea, formatCount, formatParcelCount, formatPrice } from "./format";
import type { ListedParcel, SelectionTotals } from "./campaignApi";

/** The totals of selected parcels, with what the price stands on. */
export function Totals({ totals }: { totals: SelectionTotals }) {
  return (
    <div>
      <dl className="grid grid-cols-2 gap-3">
        <div>
          <dt className="text-sm text-black/60">Výměra celkem</dt>
          <dd className="text-xl font-semibold">{formatArea(totals.area)}</dd>
        </div>
        <div>
          <dt className="text-sm text-black/60">Základní cena podle BPEJ celkem</dt>
          <dd className="text-xl font-semibold">
            {totals.basePrice === null ? "z BPEJ nelze určit" : formatPrice(totals.basePrice)}
          </dd>
        </div>
      </dl>
      {totals.basePrice !== null && (
        <p className="mt-1 text-sm text-black/60">
          Podle § 6 odst. 1 až 3 vyhlášky č. 441/2013 Sb. Bez přirážek a srážek podle přílohy 5.
          Předpokládá, že územní plán ponechá pozemky zemědělské. Části bez bonitovaného dílu v ní
          nejsou.
          {totals.undetermined > 0 &&
            ` U ${formatCount(totals.undetermined)} z ${formatCount(totals.count)} parcel cenu z BPEJ nelze určit.`}
        </p>
      )}
    </div>
  );
}

/** The parcels of a selection. The server sends only the first ones of a long list. */
export function ParcelList({ parcels, count }: { parcels: ListedParcel[]; count: number }) {
  return (
    <>
      <ul aria-label="Parcely" className="flex flex-col gap-1">
        {parcels.map((parcel) => (
          <li key={parcel.id} className="flex justify-between gap-4">
            <span>
              <span className="font-semibold">{parcel.number}</span>{" "}
              <span className="text-sm">k. ú. {parcel.cadastralArea}</span>
            </span>
            <span className="text-right">{formatArea(parcel.area)}</span>
          </li>
        ))}
      </ul>
      {count > parcels.length && (
        <p className="text-sm text-black/60">
          V seznamu je prvních {parcels.length}, celkem {formatParcelCount(count)}.
        </p>
      )}
    </>
  );
}
