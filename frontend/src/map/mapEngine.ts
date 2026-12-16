import "maplibre-gl/dist/maplibre-gl.css";
import { addProtocol, Map as MapLibreMap, setWorkerUrl } from "maplibre-gl";
// MapLibre looks for its worker next to its own module, which bundling breaks,
// so Vite bundles the worker and we hand MapLibre its URL.
import workerUrl from "maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url";
import { Protocol } from "pmtiles";
import { basemapArchive } from "./basemapArchive";
import { buildStyle, mapLayers } from "./layers";
import { fitPadding } from "./leftPanel";
import { fetchOkresView } from "./okresView";

setWorkerUrl(workerUrl);
// The basemap is one PMTiles file, which MapLibre reads in parts with range requests.
const protocol = new Protocol();
protocol.add(basemapArchive);
addProtocol("pmtiles", protocol.tile);

/**
 * Approximate centre of okres Jičín as [longitude, latitude], picked by hand and
 * never shown to users. As soon as the bounds of the imported okres are known, the map
 * fits them and keeps the view near them, where the basemap is.
 */
const INITIAL_CENTER: [number, number] = [15.4, 50.43];
const INITIAL_ZOOM = 9;

/** A map being built, with the choice whether it still fits the okres once its bounds are in. */
export interface StartedMap {
  map: MapLibreMap;
  /** Keeps the view as it is, because the URL already names one. */
  keepView: () => void;
  /**
   * Settles once the map has loaded for the first time. MapLibre tells that only once, which on
   * the landing page is before the map page listens, and map.loaded() is false again whenever
   * tiles are on their way.
   */
  loaded: Promise<void>;
}

/** Builds the map in its own element, which the caller places on the page. */
export function startMap(fitOkres: boolean): StartedMap {
  const container = document.createElement("div");
  container.className = "size-full";
  const map = new MapLibreMap({
    container,
    style: buildStyle(mapLayers),
    center: INITIAL_CENTER,
    zoom: INITIAL_ZOOM,
    // Checking the style blocks the main thread at start. A unit test checks it instead.
    validateStyle: false,
    // The credits of each layer come with its source, the page lists them all.
    attributionControl: {
      compact: true,
      customAttribution: '<a href="/zdroje-dat">Zdroje dat</a>',
    },
  });
  const loaded = new Promise<void>((resolve) => {
    map.once("load", () => resolve());
  });
  let fit = fitOkres;
  void fetchOkresView().then((view) => {
    if (view === null) return;
    // The view may never leave the okres, but the whole screen counts, also the part under the
    // left panel. So the limit reaches as far west as the panel covers once the okres fits
    // beside it, or the map could not zoom out far enough to show all of it.
    const padding = fitPadding();
    const [[west, south], [east, north]] = view.maxBounds;
    const [[okresWest], [okresEast]] = view.bounds;
    const besidePanel = Math.max(1, window.innerWidth - padding.left - padding.right);
    const degreesPerPixel = (okresEast - okresWest) / besidePanel;
    map.setMaxBounds([
      [west - padding.left * degreesPerPixel, south],
      [east, north],
    ]);
    // The okres fits beside the left panel, so all of it is in sight.
    if (fit) map.fitBounds(view.bounds, { animate: false, padding });
  });
  return {
    map,
    loaded,
    keepView: () => {
      fit = false;
    },
  };
}

/** The view in a URL hash as MapLibre writes it: zoom/latitude/longitude[/bearing[/pitch]]. */
export function viewFromHash(
  hash: string,
): { zoom: number; center: [number, number]; bearing: number; pitch: number } | null {
  const parts = hash.replace(/^#/, "").split("/").map(Number);
  if (parts.length < 3 || parts.length > 5 || parts.some(Number.isNaN)) return null;
  const [zoom = 0, latitude = 0, longitude = 0, bearing = 0, pitch = 0] = parts;
  return { zoom, center: [longitude, latitude], bearing, pitch };
}

function round(value: number, places: number): number {
  const factor = 10 ** Math.max(places, 0);
  return Math.round(value * factor) / factor;
}

/**
 * Keeps the view in the URL hash, so a shared or reloaded URL shows the same place. MapLibre
 * can do this itself, but only from the start, and a map built ahead on the landing page must
 * not write its view into the landing page's URL.
 */
export function followUrlHash(map: MapLibreMap): () => void {
  const read = () => {
    const view = viewFromHash(window.location.hash);
    if (view !== null) map.jumpTo(view);
  };
  const write = () => {
    const zoom = map.getZoom();
    const { lat, lng } = map.getCenter();
    // The same precision as MapLibre's own hash.
    const digits = Math.ceil((zoom * Math.LN2 + Math.log(512 / 360 / 0.5)) / Math.LN10);
    let hash = `#${round(zoom, 2)}/${round(lat, digits)}/${round(lng, digits)}`;
    const bearing = map.getBearing();
    const pitch = map.getPitch();
    if (bearing !== 0 || pitch !== 0) hash += `/${round(bearing, 1)}`;
    if (pitch !== 0) hash += `/${Math.round(pitch)}`;
    const { pathname, search } = window.location;
    window.history.replaceState(window.history.state, "", `${pathname}${search}${hash}`);
  };
  read();
  map.on("moveend", write);
  window.addEventListener("hashchange", read);
  return () => {
    map.off("moveend", write);
    window.removeEventListener("hashchange", read);
  };
}
