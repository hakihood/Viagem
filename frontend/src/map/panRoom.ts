import { LngLat, type Map as MapLibreMap } from "maplibre-gl";
import { rightPanelWidth } from "./rightPanel";

/** Width of the whole world at zoom 0 in pixels, MapLibre's tile size. */
const WORLD_SIZE = 512;

/** How long the map takes to return, the same as the panel takes to slide away. */
const RETURN_MS = 200;

const mercatorY = (lat: number) =>
  0.5 - Math.log(Math.tan(Math.PI / 4 + (lat * Math.PI) / 360)) / (2 * Math.PI);
const latitude = (y: number) => (Math.atan(Math.exp((0.5 - y) * 2 * Math.PI)) * 360) / Math.PI - 90;
const clamp = (value: number, low: number, high: number) => Math.min(Math.max(value, low), high);

/**
 * Keeps the view in the map's bounds as MapLibre itself does, but lets it go further east by
 * the given number of pixels, the same at every zoom. The lowest zoom stays as it was.
 */
function constrain(map: MapLibreMap, center: LngLat, wantedZoom: number, extra: number) {
  const zoom = clamp(wantedZoom, map.getMinZoom(), map.getMaxZoom());
  const bounds = map.getMaxBounds();
  if (bounds === null) return { center, zoom };
  const { clientWidth, clientHeight } = map.getContainer();
  const west = bounds.getWest() / 360;
  const east = bounds.getEast() / 360;
  const north = mercatorY(bounds.getNorth());
  const south = mercatorY(bounds.getSouth());
  const world = Math.max(
    WORLD_SIZE * 2 ** zoom,
    clientWidth / (east - west),
    clientHeight / (south - north),
  );
  const halfWidth = clientWidth / 2 / world;
  const halfHeight = clientHeight / 2 / world;
  const x = clamp(center.lng / 360, west + halfWidth, east - halfWidth + extra / world);
  const y = clamp(mercatorY(center.lat), north + halfHeight, south - halfHeight);
  return { center: new LngLat(x * 360, latitude(y)), zoom: Math.log2(world / WORLD_SIZE) };
}

/** The maps on their way back after the panel closed, with what ends their room. */
const returning = new WeakMap<MapLibreMap, () => void>();

/**
 * Lets the map move further east while the right panel is open, so what lies under the panel can
 * be pulled out beside it. Returns the function that takes the room back once the panel closes.
 */
export function makeRoomForRightPanel(map: MapLibreMap): () => void {
  // The panel opened again before the map got back.
  const unfinished = returning.get(map);
  if (unfinished !== undefined) map.off("moveend", unfinished);
  map.setTransformConstrain((center, zoom) => constrain(map, center, zoom, rightPanelWidth()));

  return () => {
    const endRoom = () => {
      returning.delete(map);
      map.setTransformConstrain(null);
    };
    const center = map.getCenter();
    const allowed = constrain(map, center, map.getZoom(), 0).center;
    if (center.lng - allowed.lng < 1e-9) {
      endRoom();
      return;
    }
    // The view is past the usual bounds, so it slides back together with the panel. The room ends
    // only then, MapLibre would otherwise jump back at once and not report the move.
    map.stop();
    returning.set(map, endRoom);
    map.once("moveend", endRoom);
    map.easeTo({ center: allowed, duration: RETURN_MS });
  };
}
