import { CONSENT_VERSION } from "./consent";

export interface OfferContact {
  name: string;
  email: string;
  phone: string;
  /** The honeypot. People never see it, so it stays empty unless a bot fills it in. */
  website: string;
}

export type SubmitResult =
  | { ok: true; deletionToken: string }
  | { ok: false; reason: "invalid"; fields: string[] }
  | { ok: false; reason: "too_many" | "failed" };

function isObject(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null;
}

/** POST /api/offers. The consent is given by sending, the form does not send without it. */
export async function submitOffer(
  parcels: { id: number; share: string | null }[],
  contact: OfferContact,
): Promise<SubmitResult> {
  const response = await fetch("/api/offers", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ parcels, ...contact, consent: true, consentVersion: CONSENT_VERSION }),
  });
  const body: unknown = await response.json().catch(() => null);
  if (response.status === 201 && isObject(body) && typeof body["deletionToken"] === "string") {
    return { ok: true, deletionToken: body["deletionToken"] };
  }
  if (response.status === 422 && isObject(body) && Array.isArray(body["fields"])) {
    return { ok: false, reason: "invalid", fields: body["fields"].map(String) };
  }
  return { ok: false, reason: response.status === 429 ? "too_many" : "failed" };
}

/**
 * POST /api/offers/deletion with the private token.
 * @returns whether an offer was deleted
 */
export async function deleteOffer(token: string): Promise<boolean> {
  const response = await fetch("/api/offers/deletion", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ token }),
  });
  if (response.status === 204) return true;
  if (response.status === 404) return false;
  throw new Error(`Offer deletion answered ${response.status}`);
}

/** The private link of the deletion page. The token sits after #, so no server ever logs it. */
export function deletionLink(origin: string, token: string): string {
  return `${origin}/nabidka/smazani#${token}`;
}
