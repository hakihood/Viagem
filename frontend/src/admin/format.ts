const squareMetres = new Intl.NumberFormat("cs-CZ");
const dateTime = new Intl.DateTimeFormat("cs-CZ", {
  dateStyle: "medium",
  timeStyle: "short",
  timeZone: "Europe/Prague",
});

export function formatArea(area: number | null): string {
  return area === null ? "neznámá výměra" : `${squareMetres.format(area)} m²`;
}

export function formatSubmittedAt(iso: string): string {
  return dateTime.format(new Date(iso));
}
