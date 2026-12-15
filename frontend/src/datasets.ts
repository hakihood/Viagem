/** The date of every imported dataset by its name, GET /api/datasets. */
export type DatasetDates = Partial<Record<string, { date: string }>>;

function isDatasetDates(value: unknown): value is DatasetDates {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

export async function fetchDatasets(signal: AbortSignal): Promise<DatasetDates> {
  const response = await fetch("/api/datasets", { signal });
  if (!response.ok) throw new Error(`/api/datasets answered ${response.status}`);
  const body: unknown = await response.json();
  if (!isDatasetDates(body)) throw new Error("/api/datasets answered with an unknown shape");
  return body;
}

/** "2026-12-12" as "12. 12. 2026". */
export function formatDataDate(isoDate: string): string {
  const [year, month, day] = isoDate.split("-").map(Number);
  return `${day}. ${month}. ${year}`;
}
