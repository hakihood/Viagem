/** West, south, east and north in degrees. */
export type Bounds = [number, number, number, number];

export interface Code {
  code: number;
  name: string;
}

/** The public detail of a parcel, GET /api/parcels/{id}. */
export interface ParcelDetail {
  id: number;
  number: string;
  cadastralArea: Code;
  municipality: Code;
  /** Výměra in m² as registered in the cadastre. */
  area: number;
  landType: Code;
  landUse: Code | null;
  protections: Code[];
  /** Bonitované díly with their výměra in m² as published in RÚIAN. */
  bpej: { code: string; area: number }[];
  bounds: Bounds;
  /** Díly půdních bloků from LPIS on the parcel, with the overlap in m². */
  lpis: { block: string; culture: string; area: number }[];
  /** Záplavová území Q100 the parcel lies in, by stream, with the overlap in m². */
  floodZones: { stream: string; area: number }[];
  /** Protected areas the parcel lies in, with the overlap in m². */
  protectedAreas: { kind: ProtectedAreaKind; category: string; name: string; area: number }[];
  cadastre: { url: string; fallbackUrl: string };
}

/** The boundary of a parcel in degrees, GET /api/parcels/{id}/shape. Its holes follow its outline. */
export interface ParcelShape {
  type: "Polygon";
  coordinates: [number, number][][];
}

/** The feature types of the WFS of AOPK ČR we import. */
export type ProtectedAreaKind = "vzchu" | "mzchu" | "evl" | "po";

export interface SearchResult {
  type: "parcel" | "municipality" | "address";
  label: string;
  context: string;
  /** The parcel itself, or the parcel under an address point. */
  parcelId: number | null;
  bounds: Bounds;
}

function isObject(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null;
}

/** Our own API, so a light check of the shape is enough to catch a wrong endpoint. */
function isParcelDetail(value: unknown): value is ParcelDetail {
  return isObject(value) && typeof value["id"] === "number" && typeof value["number"] === "string";
}

function isParcelShape(value: unknown): value is ParcelShape {
  return isObject(value) && value["type"] === "Polygon" && Array.isArray(value["coordinates"]);
}

function isSearchAnswer(value: unknown): value is { results: SearchResult[] } {
  return isObject(value) && Array.isArray(value["results"]);
}

async function getJson(url: string, signal: AbortSignal): Promise<unknown> {
  const response = await fetch(url, { signal });
  if (!response.ok) throw new Error(`${url} answered ${response.status}`);
  const body: unknown = await response.json();
  return body;
}

export async function fetchParcel(id: number, signal: AbortSignal): Promise<ParcelDetail> {
  const body = await getJson(`/api/parcels/${id}`, signal);
  if (!isParcelDetail(body)) throw new Error(`Parcel ${id} is not a parcel detail`);
  return body;
}

export async function fetchParcelShape(id: number, signal: AbortSignal): Promise<ParcelShape> {
  const body = await getJson(`/api/parcels/${id}/shape`, signal);
  if (!isParcelShape(body)) throw new Error(`Parcel ${id} has no shape`);
  return body;
}

export async function search(query: string, signal: AbortSignal): Promise<SearchResult[]> {
  const body = await getJson(`/api/search?q=${encodeURIComponent(query)}`, signal);
  if (!isSearchAnswer(body)) throw new Error("Search answered with an unknown shape");
  return body.results;
}
