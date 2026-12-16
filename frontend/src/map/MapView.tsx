import "maplibre-gl/dist/maplibre-gl.css";
import { addProtocol, Map as MapLibreMap, setWorkerUrl } from "maplibre-gl";
// MapLibre looks for its worker next to its own module, which bundling breaks,
// so Vite bundles the worker and we hand MapLibre its URL.
import workerUrl from "maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url";
import { Protocol } from "pmtiles";
import { useEffect, useRef, useState } from "react";
import { createClickDispatcher } from "./clickDispatcher";
import { clickHandlersFor } from "./layerClicks";
import { buildStyle, mapLayers } from "./layers";
import { TAP_TARGETS_UNTIL_ZOOM } from "./layers/boundaries";
import { NO_OFFER_SELECTION, type OfferSelectionMode, type SheetControls } from "./layers/types";
import { fetchOkresView } from "./okresView";
import { parcelUnderTap } from "./parcelUnderTap";

/** Whether the parcel areas are not drawn and so cannot be tapped, as over a photo. */
function parcelAreasHidden(map: MapLibreMap): boolean {
  return (
    map.getZoom() >= TAP_TARGETS_UNTIL_ZOOM &&
    map.getLayer("parcels-fill") !== undefined &&
    map.getLayoutProperty("parcels-fill", "visibility") === "none"
  );
}

setWorkerUrl(workerUrl);
// The basemap is one PMTiles file, which MapLibre reads in parts with range requests.
addProtocol("pmtiles", new Protocol().tile);

/**
 * Approximate centre of okres Jičín as [longitude, latitude], picked by hand and
 * never shown to users. As soon as the bounds of the imported okres are known, the map
 * fits them and keeps the view near them, where the basemap is.
 */
const INITIAL_CENTER: [number, number] = [15.4, 50.43];
const INITIAL_ZOOM = 9;

interface MapViewProps {
  /** Must keep its identity between renders, or the click routing is rebuilt. */
  sheet: SheetControls;
  /** Called once the style is loaded, so its layers can be changed. */
  onReady?: (map: MapLibreMap) => void;
  /** Called with the id of a source that failed to load, for example a tile of a service. */
  onSourceError?: (sourceId: string) => void;
  /** The selection mode of a nabídka k prodeji. Must keep its identity too. */
  offer?: OfferSelectionMode;
}

export function MapView({
  sheet,
  onReady,
  onSourceError,
  offer = NO_OFFER_SELECTION,
}: MapViewProps) {
  const container = useRef<HTMLDivElement>(null);
  const [map, setMap] = useState<MapLibreMap | null>(null);

  // The map is created once. Rebuilding the click routing must never rebuild it.
  useEffect(() => {
    const element = container.current;
    if (element === null) throw new Error("Map container is not mounted");
    // Read before the map starts writing its view into the hash.
    const viewInUrl = window.location.hash !== "";

    const created = new MapLibreMap({
      container: element,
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
      // The view lives in the URL hash, so a shared or reloaded URL shows the same place.
      hash: true,
    });
    setMap(created);
    let removed = false;
    void fetchOkresView().then((view) => {
      if (removed || view === null) return;
      created.setMaxBounds(view.maxBounds);
      if (!viewInUrl) created.fitBounds(view.bounds, { animate: false });
    });

    return () => {
      removed = true;
      setMap(null);
      created.remove();
    };
  }, []);

  useEffect(() => {
    if (map === null || onReady === undefined) return undefined;
    const ready = () => onReady(map);
    if (map.loaded()) ready();
    else map.once("load", ready);
    return () => {
      map.off("load", ready);
    };
  }, [map, onReady]);

  useEffect(() => {
    if (map === null || onSourceError === undefined) return undefined;
    // MapLibre adds the id of the source to errors of its tiles.
    const report = (event: object) => {
      if ("sourceId" in event && typeof event.sourceId === "string") onSourceError(event.sourceId);
    };
    map.on("error", report);
    return () => {
      map.off("error", report);
    };
  }, [map, onSourceError]);

  useEffect(() => {
    if (map === null) return undefined;
    // Each layer module decides what a click on it does. A click on nothing closes the
    // sheet, except while parcels are being selected, when the sheet holds the selection.
    return createClickDispatcher(
      map,
      clickHandlersFor(mapLayers, { map, sheet, offer }),
      () => {
        if (!offer.isSelecting()) sheet.close();
      },
      // Over a photo or another map no layer draws the parcel areas, so the parcel under the
      // tap is looked up on the tap itself. From zoom 14 on, where the boundary areas end.
      (tap) => (parcelAreasHidden(map) ? parcelUnderTap(map, tap) : undefined),
    );
  }, [map, sheet, offer]);

  // MapLibre's CSS sets position: relative on its container and beats Tailwind's
  // layered utilities, so the positioning lives on a wrapper MapLibre never touches.
  return (
    <div className="absolute inset-0" data-testid="map">
      <div ref={container} className="size-full" />
    </div>
  );
}
