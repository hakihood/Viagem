import { postJson, readJson } from "./adminRequest";

export type AcquisitionStatus = "interest" | "contacted" | "negotiating" | "acquired" | "rejected";

/**
 * The stavy výkupu with their colour on the map. The colours come from the palette of Okabe
 * and Ito, which people with a colour vision deficiency can tell apart.
 */
export const ACQUISITION_STATUSES: readonly {
  status: AcquisitionStatus;
  name: string;
  color: string;
}[] = [
  { status: "interest", name: "zájem", color: "#e69f00" },
  { status: "contacted", name: "osloveno", color: "#56b4e9" },
  { status: "negotiating", name: "jedná se", color: "#cc79a7" },
  { status: "acquired", name: "vykoupeno", color: "#009e73" },
  { status: "rejected", name: "zamítnuto", color: "#d55e00" },
];

export function statusName(status: AcquisitionStatus | null): string {
  return ACQUISITION_STATUSES.find((known) => known.status === status)?.name ?? "bez stavu";
}

/** GET and PUT /api/admin/parcels/{id}/acquisition */
export interface ParcelAcquisition {
  status: AcquisitionStatus | null;
  /** The newest change first. */
  history: { status: AcquisitionStatus | null; changedAt: string; username: string }[];
}

/** GET /api/admin/acquisition: only the parcels that have a stav, column wise. */
export interface AcquisitionMap {
  ids: number[];
  statuses: AcquisitionStatus[];
  /** [longitude, latitude] of each parcel */
  points: [number, number][];
}

function isParcelAcquisition(value: unknown): value is ParcelAcquisition {
  return (
    typeof value === "object" &&
    value !== null &&
    "status" in value &&
    "history" in value &&
    Array.isArray(value.history)
  );
}

function isAcquisitionMap(value: unknown): value is AcquisitionMap {
  return (
    typeof value === "object" &&
    value !== null &&
    "ids" in value &&
    Array.isArray(value.ids) &&
    "points" in value &&
    Array.isArray(value.points)
  );
}

export async function fetchParcelAcquisition(
  parcelId: number,
  signal: AbortSignal,
): Promise<ParcelAcquisition> {
  const url = `/api/admin/parcels/${parcelId}/acquisition`;
  return readJson(await fetch(url, { signal }), isParcelAcquisition);
}

export async function setParcelAcquisition(
  parcelId: number,
  status: AcquisitionStatus | null,
  csrfToken: string,
): Promise<ParcelAcquisition> {
  const url = `/api/admin/parcels/${parcelId}/acquisition`;
  return readJson(await postJson(url, { status }, csrfToken, "PUT"), isParcelAcquisition);
}

export async function fetchAcquisitionMap(): Promise<AcquisitionMap> {
  return readJson(await fetch("/api/admin/acquisition"), isAcquisitionMap);
}
