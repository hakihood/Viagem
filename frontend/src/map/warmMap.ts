import mapLibreUrl from "virtual:maplibre-url";
import workerUrl from "maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url";
import type { StartedMap } from "./mapEngine";

/*
 * The map gets ready ahead of the map page in two steps.
 * Download: MapLibre and its worker are fetched without running them, so nothing on screen waits.
 * Warm up: the map is built out of sight once the landing page holds still, which takes the
 * main thread for a while, and the map page then takes it over already drawn.
 */

let downloaded = false;
let warming: Promise<StartedMap> | null = null;
let hiddenHost: HTMLDivElement | null = null;

function addLink(rel: string, href: string, as?: string) {
  const link = document.createElement("link");
  link.rel = rel;
  link.href = href;
  if (as !== undefined) link.as = as;
  document.head.append(link);
}

/** Fetches MapLibre and its worker into the cache without running them. */
export function downloadMap(): void {
  if (downloaded) return;
  downloaded = true;
  // Only a build knows MapLibre's own file. During development it loads with the map.
  if (mapLibreUrl !== null) addLink("modulepreload", mapLibreUrl);
  addLink("prefetch", workerUrl, "worker");
}

/** Builds the map out of sight, once. */
export function warmUpMap(): void {
  if (warming !== null) return;
  downloadMap();
  warming = import("./mapEngine").then(({ startMap }) => {
    // The same size as the map page, so the first tiles are the ones it shows.
    const host = document.createElement("div");
    host.setAttribute("aria-hidden", "true");
    host.style.cssText =
      "position:fixed;inset:0;visibility:hidden;pointer-events:none;z-index:-1;overflow:hidden";
    document.body.append(host);
    hiddenHost = host;
    const started = startMap(true);
    host.append(started.map.getContainer());
    return started;
  });
  warming.catch(() => {
    warming = null;
  });
}

/** Whether a map is being built ahead, so the map page should take it over at once. */
export function mapWarming(): boolean {
  return warming !== null;
}

/** Hands over the map built ahead, once. Null when none was started. */
export function takeWarmMap(): Promise<StartedMap> | null {
  const taken = warming;
  warming = null;
  if (taken === null) return null;
  return taken.then((started) => {
    const host = hiddenHost;
    hiddenHost = null;
    queueMicrotask(() => host?.remove());
    return started;
  });
}
