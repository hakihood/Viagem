import type { ParcelAttributes } from "./adminFilter";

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

function isAttributes(value: unknown): value is ParcelAttributes {
  return isObject(value) && Array.isArray(value["ids"]) && Array.isArray(value["basePrice"]);
}

function isBlocks(value: unknown): value is { blocks: FarmlandBlock[] } {
  return isObject(value) && Array.isArray(value["blocks"]);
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
