import type { Bounds } from "../parcels/api";
import type { SelectionTotals } from "./campaignApi";

export interface AdminSessionState {
  username: string | null;
  csrfToken: string | null;
  demoCredentials: { username: string; password: string } | null;
}

export interface OfferSummary {
  id: number;
  submittedAt: string;
  name: string;
  email: string | null;
  phone: string | null;
  parcelCount: number;
  /** Total výměra in m² of the offered parcels we still know. */
  area: number | null;
}

export interface OfferParcel {
  id: number;
  /** Null when the cadastre cancelled the parcel since the offer. */
  number: string | null;
  cadastralArea: string | null;
  area: number | null;
  /** The spoluvlastnický podíl, null for the whole parcel. */
  share: string | null;
  /** Základní cena podle BPEJ of the whole parcel in Kč, whatever the podíl. Null when it cannot be determined. */
  basePrice: number | null;
}

export interface OfferDetail extends Omit<OfferSummary, "parcelCount" | "area"> {
  consentVersion: string;
  parcels: OfferParcel[];
  totals: SelectionTotals;
  /** Number of offered parcels the cadastre cancelled since the offer, not counted in `totals`. */
  cancelled: number;
  bounds: Bounds | null;
}

/** Our own API, so a light check of the shape is enough to catch a wrong endpoint. */
function isObject(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null;
}

async function json(response: Response): Promise<unknown> {
  if (!response.ok) throw new Error(`${response.url} answered ${response.status}`);
  const body: unknown = await response.json();
  return body;
}

function isOfferSummary(value: unknown): value is OfferSummary {
  return (
    isObject(value) && typeof value["id"] === "number" && typeof value["submittedAt"] === "string"
  );
}

function isOfferDetail(value: unknown): value is OfferDetail {
  return isObject(value) && typeof value["id"] === "number" && Array.isArray(value["parcels"]);
}

function isSession(value: unknown): value is AdminSessionState {
  return isObject(value) && "username" in value && "demoCredentials" in value;
}

export async function fetchSession(): Promise<AdminSessionState> {
  const body = await json(await fetch("/api/admin/session"));
  if (!isSession(body)) throw new Error("The session answered with an unknown shape");
  return body;
}

/** @returns the CSRF token of the new session, or null when the credentials are wrong */
export async function logIn(username: string, password: string): Promise<string | null> {
  const response = await fetch("/api/admin/login", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ username, password }),
  });
  if (response.status === 401) return null;
  const body = await json(response);
  if (!isObject(body) || typeof body["csrfToken"] !== "string") {
    throw new Error("The login answered with an unknown shape");
  }
  return body["csrfToken"];
}

export async function logOut(csrfToken: string): Promise<void> {
  await fetch("/api/admin/logout", { method: "POST", headers: { "X-CSRF-Token": csrfToken } });
}

export async function fetchOffers(): Promise<OfferSummary[]> {
  const body = await json(await fetch("/api/admin/offers"));
  const offers: unknown = isObject(body) ? body["offers"] : null;
  if (!Array.isArray(offers) || !offers.every(isOfferSummary)) {
    throw new Error("The offer list answered with an unknown shape");
  }
  return offers;
}

/** @returns the offer, or null when it does not exist (any more) */
export async function fetchOffer(id: number): Promise<OfferDetail | null> {
  const response = await fetch(`/api/admin/offers/${id}`);
  if (response.status === 404) return null;
  const body = await json(response);
  if (!isOfferDetail(body)) throw new Error("The offer answered with an unknown shape");
  return body;
}

export async function deleteOfferAsAdmin(id: number, csrfToken: string): Promise<void> {
  const response = await fetch(`/api/admin/offers/${id}`, {
    method: "DELETE",
    headers: { "X-CSRF-Token": csrfToken },
  });
  if (response.status !== 204 && response.status !== 404) {
    throw new Error(`Offer deletion answered ${response.status}`);
  }
}
