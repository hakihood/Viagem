const squareMetres = new Intl.NumberFormat("cs-CZ");
const dateTime = new Intl.DateTimeFormat("cs-CZ", {
  dateStyle: "medium",
  timeStyle: "short",
  timeZone: "Europe/Prague",
});

export function formatArea(area: number | null): string {
  return area === null ? "neznámá výměra" : `${squareMetres.format(area)} m²`;
}

const crowns = new Intl.NumberFormat("cs-CZ", {
  style: "currency",
  currency: "CZK",
  maximumFractionDigits: 0,
});

export function formatPrice(price: number): string {
  return crowns.format(price);
}

export function formatCount(count: number): string {
  return squareMetres.format(count);
}

export function formatParcelCount(count: number): string {
  const noun = count === 1 ? "parcela" : count >= 2 && count <= 4 ? "parcely" : "parcel";
  return `${squareMetres.format(count)} ${noun}`;
}

export function formatSubmittedAt(iso: string): string {
  return dateTime.format(new Date(iso));
}
