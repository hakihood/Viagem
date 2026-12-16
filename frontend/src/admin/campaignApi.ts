import { postJson, readJson, saveFile } from "./adminRequest";

/** The totals of selected parcels, always computed by the server (ADR 0009). */
export interface SelectionTotals {
  count: number;
  /** m² */
  area: number;
  /** Součet základních cen podle BPEJ in Kč, null when no parcel has one. */
  basePrice: number | null;
  /** How many parcels have no základní cena podle BPEJ. */
  undetermined: number;
}

export interface ListedParcel {
  id: number;
  number: string;
  cadastralArea: string;
  /** m² */
  area: number;
  basePrice: number | null;
}

/** POST /api/admin/selection */
export interface Selection extends SelectionTotals {
  ids: number[];
  /** The first parcels, for a list. */
  parcels: ListedParcel[];
}

/** GET /api/admin/campaigns */
export interface CampaignSummary {
  id: number;
  createdAt: string;
  count: number;
  area: number;
  cadastralAreas: string[];
}

/** GET /api/admin/campaigns/{id} */
export interface CampaignDetail extends SelectionTotals {
  id: number;
  createdAt: string;
  /** Parcels the cadastre cancelled since the kampaň was made. */
  cancelled: number;
  parcels: ListedParcel[];
  message: string;
}

/** [longitude, latitude] */
export type LassoPoint = [number, number];

/** The lasso holds more parcels than a selection can. */
export class TooManyParcels extends Error {}

function isObject(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null;
}

function isSelection(value: unknown): value is Selection {
  return isObject(value) && Array.isArray(value["ids"]) && Array.isArray(value["parcels"]);
}

function isCampaignList(value: unknown): value is { campaigns: CampaignSummary[] } {
  return isObject(value) && Array.isArray(value["campaigns"]);
}

function isCampaign(value: unknown): value is CampaignDetail {
  return isObject(value) && typeof value["message"] === "string" && Array.isArray(value["parcels"]);
}

function isCreated(value: unknown): value is { id: number } {
  return isObject(value) && typeof value["id"] === "number";
}

/** @returns the parcels with those inside the lasso added, and their totals */
export async function fetchSelection(
  parcels: number[],
  lasso: LassoPoint[] | null,
  csrfToken: string,
): Promise<Selection> {
  const body = lasso === null ? { parcels } : { parcels, lasso };
  const response = await postJson("/api/admin/selection", body, csrfToken);
  if (response.status === 422) {
    const answer: unknown = await response.json();
    if (isObject(answer) && answer["error"] === "too_many") throw new TooManyParcels();
    throw new Error("The server refused the selection");
  }
  return readJson(response, isSelection);
}

export async function exportParcels(
  format: "csv" | "geojson",
  parcels: number[],
  csrfToken: string,
): Promise<void> {
  await saveFile(await postJson(`/api/admin/export/${format}`, { parcels }, csrfToken));
}

/** @returns the id of the new kampaň */
export async function createCampaign(parcels: number[], csrfToken: string): Promise<number> {
  const response = await postJson("/api/admin/campaigns", { parcels }, csrfToken);
  return (await readJson(response, isCreated)).id;
}

export async function fetchCampaigns(): Promise<CampaignSummary[]> {
  return (await readJson(await fetch("/api/admin/campaigns"), isCampaignList)).campaigns;
}

/** @returns the kampaň, or null when it does not exist */
export async function fetchCampaign(id: number): Promise<CampaignDetail | null> {
  const response = await fetch(`/api/admin/campaigns/${id}`);
  return response.status === 404 ? null : readJson(response, isCampaign);
}

/** Deletes a kampaň, not its parcels. A kampaň that is already gone counts as deleted. */
export async function deleteCampaign(id: number, csrfToken: string): Promise<void> {
  const response = await fetch(`/api/admin/campaigns/${id}`, {
    method: "DELETE",
    headers: { "X-CSRF-Token": csrfToken },
  });
  if (response.status !== 204 && response.status !== 404) {
    throw new Error(`Campaign deletion answered ${response.status}`);
  }
}

/** Saves the message as a PDF. */
export async function downloadPdf(id: number, csrfToken: string): Promise<void> {
  await saveFile(await postJson(`/api/admin/campaigns/${id}/pdf`, {}, csrfToken));
}
