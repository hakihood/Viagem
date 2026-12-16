import type { CadastreLookup } from "../admin/insightApi";

const whole = new Intl.NumberFormat("cs-CZ");
const readAt = new Intl.DateTimeFormat("cs-CZ", {
  dateStyle: "medium",
  timeStyle: "short",
  timeZone: "Europe/Prague",
});

/**
 * The calls of the API key as a sentence, with the time they were read. A kept answer is up
 * to 24 hours old, so the count is never shown as current.
 */
export function callsNote({
  callsMade,
  callLimit,
  callsAsOf,
}: Pick<CadastreLookup, "callsMade" | "callLimit" | "callsAsOf">): string {
  if (callsMade === null) return "";
  const asOf = callsAsOf === null ? "" : `, stav k ${readAt.format(new Date(callsAsOf))}`;
  const count =
    callLimit === null
      ? `Klíč v aktuálním období použil ${whole.format(callsMade)} volání`
      : `Zbývá ${whole.format(Math.max(0, callLimit - callsMade))} z ${whole.format(callLimit)} volání`;
  return ` ${count}${asOf}.`;
}
