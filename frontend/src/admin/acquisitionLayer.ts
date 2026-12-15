import type { GeoJSONSource, Map as MapLibreMap } from "maplibre-gl";
import { colorByLandType, parcelFeature } from "../map/layers/parcels";
import { ACQUISITION_STATUSES, type AcquisitionMap, fetchAcquisitionMap } from "./acquisition";
import { addParcelFill, removeLayer } from "./parcelFill";

const FILL = "parcels-acquisition";
/** Dots for far zooms, where a parcel is smaller than a pixel. Also the id of their source. */
const DOTS = "acquisition-dots";
const DOTS_UNTIL_ZOOM = 14;

/** Colour of the parcels while the mode is on, so only the stav výkupu stands out. */
const CALM = "#ece8df";

const [first, ...others] = ACQUISITION_STATUSES.map(
  ({ status, color }) => [status, color] as const,
);
if (first === undefined) throw new Error("There is no stav výkupu");
const colours = [...first, ...others.flat()] as const;

/** The parcels with a feature state on each map that is in the mode. */
const shown = new WeakMap<MapLibreMap, number[]>();

/**
 * Colours the map by stav výkupu. Until it is called the map pays nothing for it: no
 * layer, no source and no feature state. Only parcels that have a stav get a feature state.
 */
export async function showAcquisition(map: MapLibreMap): Promise<void> {
  if (shown.has(map)) return;
  shown.set(map, []);
  map.setPaintProperty("parcels-fill", "fill-color", CALM);
  addParcelFill(map, FILL, {
    "fill-color": [
      "match",
      ["to-string", ["feature-state", "acquisition"]],
      ...colours,
      "rgba(0, 0, 0, 0)",
    ],
  });
  map.addSource(DOTS, { type: "geojson", data: { type: "FeatureCollection", features: [] } });
  map.addLayer({
    id: DOTS,
    type: "circle",
    source: DOTS,
    maxzoom: DOTS_UNTIL_ZOOM,
    paint: {
      "circle-color": ["match", ["get", "status"], ...colours, "#000000"],
      "circle-radius": ["interpolate", ["linear"], ["zoom"], 8, 3, DOTS_UNTIL_ZOOM, 6],
      "circle-stroke-color": "#ffffff",
      "circle-stroke-width": 1,
    },
  });
  await refreshAcquisition(map);
}

/** Brings the colours up to date after a stav changed. Does nothing while the mode is off. */
export async function refreshAcquisition(map: MapLibreMap): Promise<void> {
  if (!shown.has(map)) return;
  const statuses = await fetchAcquisitionMap();
  // The mode may have ended meanwhile.
  const previous = shown.get(map);
  if (previous === undefined) return;
  shown.set(map, statuses.ids);
  draw(map, previous, statuses);
}

function draw(
  map: MapLibreMap,
  previous: readonly number[],
  { ids, statuses, points }: AcquisitionMap,
): void {
  const current = new Set(ids);
  for (const id of previous) {
    if (!current.has(id)) map.removeFeatureState(parcelFeature(id), "acquisition");
  }
  ids.forEach((id, index) => {
    map.setFeatureState(parcelFeature(id), { acquisition: statuses[index] });
  });
  void map.getSource<GeoJSONSource>(DOTS)?.setData({
    type: "FeatureCollection",
    features: points.map((coordinates, index) => ({
      type: "Feature",
      geometry: { type: "Point", coordinates },
      properties: { status: statuses[index] },
    })),
  });
}

export function hideAcquisition(map: MapLibreMap): void {
  const ids = shown.get(map);
  shown.delete(map);
  // The map is gone when the page is left with the mode on.
  if (ids === undefined || map.getLayer(FILL) === undefined) return;
  removeLayer(map, FILL);
  removeLayer(map, DOTS);
  map.removeSource(DOTS);
  for (const id of ids) map.removeFeatureState(parcelFeature(id), "acquisition");
  map.setPaintProperty("parcels-fill", "fill-color", colorByLandType);
}
