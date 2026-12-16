import type { ParcelAttributes } from "./adminFilter";

/** One bonitovaný díl, priced. */
export interface ValuedPart {
  code: string;
  /** m², after closing the rounding gap of 1 or 2 m² against the parcel area */
  area: number;
  /** Kč per m², null for a code without a price */
  price: number | null;
  /** 1 to 5 for třída ochrany I to V */
  protectionClass: number | null;
  value: number | null;
}

/** GET /api/admin/parcels/{id} */
export interface AdminParcel {
  valuation: {
    /** Základní cena podle BPEJ in Kč, null when it cannot be determined. */
    basePrice: number | null;
    notDeterminable: "landType" | "noBpej" | null;
    /** m² of the parcel without a priced bonitovaný díl */
    uncoveredArea: number;
    protectionClasses: number[];
    parts: ValuedPart[];
  };
  lpis: {
    block: string;
    culture: string;
    area: number;
    /** ID_UZ of LPIS */
    landUser: number | null;
    /** ha of all díly of the uživatel půdy in the okres */
    landUserArea: number | null;
  }[];
}

export type CadastreStatus =
  | "notConfigured"
  | "found"
  | "notFound"
  | "limitReached"
  | "keyRejected"
  | "unavailable";

/** GET /api/admin/parcels/{id}/cadastre */
export interface CadastreLookup {
  status: CadastreStatus;
  ownershipSheet: number | null;
  plombs: { type: string; number: number; year: number; office: number }[];
  callsMade: number | null;
  callLimit: number | null;
  /** When the number of calls was read, up to 24 hours ago for a kept answer. */
  callsAsOf: string | null;
  dataAsOf: string | null;
  url: string;
  fallbackUrl: string;
}

export interface FarmlandBlock {
  /** m² */
  area: number;
  parcels: number[];
}

function isObject(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null;
}

async function getJson(url: string, signal: AbortSignal | null = null): Promise<unknown> {
  const response = await fetch(url, { signal });
  if (!response.ok) throw new Error(`${url} answered ${response.status}`);
  const body: unknown = await response.json();
  return body;
}

/** Our own API, so a light check of the shape is enough to catch a wrong endpoint. */
function isAdminParcel(value: unknown): value is AdminParcel {
  return isObject(value) && isObject(value["valuation"]) && Array.isArray(value["lpis"]);
}

function isCadastreLookup(value: unknown): value is CadastreLookup {
  return isObject(value) && typeof value["status"] === "string" && typeof value["url"] === "string";
}

function isAttributes(value: unknown): value is ParcelAttributes {
  return isObject(value) && Array.isArray(value["ids"]) && Array.isArray(value["basePrice"]);
}

function isBlocks(value: unknown): value is { blocks: FarmlandBlock[] } {
  return isObject(value) && Array.isArray(value["blocks"]);
}

export async function fetchAdminParcel(id: number, signal: AbortSignal): Promise<AdminParcel> {
  const body = await getJson(`/api/admin/parcels/${id}`, signal);
  if (!isAdminParcel(body)) throw new Error(`Parcel ${id} has no admin detail`);
  return body;
}

export async function fetchCadastre(id: number, signal: AbortSignal): Promise<CadastreLookup> {
  const body = await getJson(`/api/admin/parcels/${id}/cadastre`, signal);
  if (!isCadastreLookup(body)) throw new Error(`Parcel ${id} has no cadastre lookup`);
  return body;
}

export async function fetchAttributes(): Promise<ParcelAttributes> {
  const body = await getJson("/api/admin/parcels/attributes");
  if (!isAttributes(body)) throw new Error("The attributes answered with an unknown shape");
  return body;
}

export async function fetchBlocks(minArea: number): Promise<FarmlandBlock[]> {
  const body = await getJson(`/api/admin/blocks?minArea=${minArea}`);
  if (!isBlocks(body)) throw new Error("The blocks answered with an unknown shape");
  return body.blocks;
}
