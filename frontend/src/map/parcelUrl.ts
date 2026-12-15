/**
 * The selected parcel lives in the query string as ?parcela=<RÚIAN id>. The map view
 * lives in the hash, which MapLibre keeps up to date itself.
 */
const PARAMETER = "parcela";

export function parcelFromUrl(href: string): number | null {
  const value = new URL(href).searchParams.get(PARAMETER);
  return value !== null && /^\d+$/.test(value) ? Number(value) : null;
}

export function urlWithParcel(href: string, parcelId: number | null): string {
  const url = new URL(href);
  if (parcelId === null) url.searchParams.delete(PARAMETER);
  else url.searchParams.set(PARAMETER, String(parcelId));
  return url.toString();
}
