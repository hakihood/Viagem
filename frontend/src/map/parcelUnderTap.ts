import type { ClickedFeature } from "./clickDispatcher";
import type { FilterSpecification } from "maplibre-gl";

/** The layer whose handler a parcel found under a tap goes to. */
const PARCEL_LAYER = "parcels-fill";

type TileGeometry =
  | { type: "Polygon"; coordinates: Ring[] }
  | { type: "MultiPolygon"; coordinates: Ring[][] }
  | { type: "Point" | "MultiPoint" | "LineString" | "MultiLineString"; coordinates: unknown }
  | { type: "GeometryCollection"; geometries: unknown };

interface TileFeature {
  id?: number | string | undefined;
  properties: Record<string, unknown>;
  geometry: TileGeometry;
}

/** The part of maplibregl.Map that finds the parcels of the loaded tiles. */
export interface ParcelSourceMap {
  querySourceFeatures(
    source: string,
    options: { sourceLayer: string; filter: FilterSpecification },
  ): TileFeature[];
}

type Ring = readonly (readonly number[])[];

function inRing(ring: Ring, lng: number, lat: number): boolean {
  let inside = false;
  for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
    const [xi = 0, yi = 0] = ring[i] ?? [];
    const [xj = 0, yj = 0] = ring[j] ?? [];
    if (yi > lat !== yj > lat && lng < ((xj - xi) * (lat - yi)) / (yj - yi) + xi) inside = !inside;
  }
  return inside;
}

/** A polygon is a ring and its holes: a point in a hole is outside. */
function inPolygon(rings: readonly Ring[], lng: number, lat: number): boolean {
  const [outer, ...holes] = rings;
  if (outer === undefined || !inRing(outer, lng, lat)) return false;
  return !holes.some((hole) => inRing(hole, lng, lat));
}

function holds(geometry: TileGeometry, lng: number, lat: number): boolean {
  if (geometry.type === "Polygon") return inPolygon(geometry.coordinates, lng, lat);
  if (geometry.type === "MultiPolygon") {
    return geometry.coordinates.some((polygon) => inPolygon(polygon, lng, lat));
  }
  return false;
}

/**
 * The parcel under a tapped point, found among the parcels of the tiles that are loaded.
 * It lets a tap reach a parcel when no layer draws the parcel areas, as over a photo, and
 * it costs something only on the tap itself, never while the map moves.
 */
export function parcelUnderTap(
  map: ParcelSourceMap,
  { lng, lat }: { lng: number; lat: number },
): ClickedFeature | undefined {
  const features = map.querySourceFeatures("parcels", {
    sourceLayer: "parcels",
    filter: ["==", ["geometry-type"], "Polygon"],
  });
  const found = features.find((feature) => holds(feature.geometry, lng, lat));
  if (found === undefined) return undefined;
  return { id: found.id, layer: { id: PARCEL_LAYER }, properties: found.properties };
}
