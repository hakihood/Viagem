import type { Map as MapLibreMap } from "maplibre-gl";
import { useContext, useEffect, useRef, useState } from "react";
import { createClickDispatcher } from "./clickDispatcher";
import { clickHandlersFor } from "./layerClicks";
import { mapLayers } from "./layers";
import { TAP_TARGETS_UNTIL_ZOOM } from "./layers/boundaries";
import { followUrlHash, type StartedMap, startMap, viewFromHash } from "./mapEngine";
import type { ParcelChooser } from "./mapMode";
import { makeRoomForRightPanel } from "./panRoom";
import { parcelUnderTap } from "./parcelUnderTap";
import { RightPanelOpen } from "./rightPanel";
import { takeWarmMap } from "./warmMap";

/** Whether the parcel areas are not drawn and so cannot be tapped, as over a photo. */
function parcelAreasHidden(map: MapLibreMap): boolean {
  return (
    map.getZoom() >= TAP_TARGETS_UNTIL_ZOOM &&
    map.getLayer("parcels-fill") !== undefined &&
    map.getLayoutProperty("parcels-fill", "visibility") === "none"
  );
}

interface MapViewProps {
  /** Decides what a tap on a parcel means. Must keep its identity, or the click routing is rebuilt. */
  chooser: ParcelChooser;
  /** Called once the style is loaded, so its layers can be changed. */
  onReady?: (map: MapLibreMap) => void;
  /** Called with the id of a source that failed to load, for example a tile of a service. */
  onSourceError?: (sourceId: string) => void;
  /** Called once the map has drawn its first view in full. */
  onDrawn?: () => void;
}

export function MapView({ chooser, onReady, onSourceError, onDrawn }: MapViewProps) {
  const container = useRef<HTMLDivElement>(null);
  const [map, setMap] = useState<MapLibreMap | null>(null);
  const [loadedMap, setLoadedMap] = useState<MapLibreMap | null>(null);
  const rightPanelOpen = useContext(RightPanelOpen);

  // Before the effect that owns the map, so on leaving the page it ends while the map still is.
  useEffect(() => {
    if (map === null || !rightPanelOpen) return undefined;
    return makeRoomForRightPanel(map);
  }, [map, rightPanelOpen]);

  // The map is created once, or taken over from the landing page that built it ahead.
  // Rebuilding the click routing must never rebuild it.
  useEffect(() => {
    const element = container.current;
    if (element === null) throw new Error("Map container is not mounted");
    // Read before the map starts writing its view into the hash.
    const viewInUrl = viewFromHash(window.location.hash) !== null;
    let removed = false;
    let created: MapLibreMap | null = null;
    let stopHash = () => {};
    const place = ({ map: built, keepView, loaded }: StartedMap) => {
      if (removed) {
        built.remove();
        built.getContainer().remove();
        return;
      }
      if (viewInUrl) keepView();
      element.append(built.getContainer());
      built.resize();
      stopHash = followUrlHash(built);
      created = built;
      setMap(built);
      void loaded.then(() => {
        if (!removed) setLoadedMap(built);
      });
    };
    const warm = takeWarmMap();
    if (warm === null) place(startMap(!viewInUrl));
    else warm.then(place, () => place(startMap(!viewInUrl)));

    return () => {
      removed = true;
      stopHash();
      setMap(null);
      setLoadedMap(null);
      // MapLibre empties its element but leaves it, and a map built again would land below it.
      created?.remove();
      created?.getContainer().remove();
    };
  }, []);

  useEffect(() => {
    if (map === null || onDrawn === undefined) return undefined;
    // Drawn once every tile in view is in. A map built ahead may already be.
    if (map.loaded() && map.areTilesLoaded()) {
      onDrawn();
      return undefined;
    }
    map.once("idle", onDrawn);
    return () => {
      map.off("idle", onDrawn);
    };
  }, [map, onDrawn]);

  useEffect(() => {
    if (loadedMap !== null) onReady?.(loadedMap);
  }, [loadedMap, onReady]);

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
    // Each layer module decides what a click on it does. A click on nothing is a choice of
    // nothing, and the chooser decides by the mode what that means.
    return createClickDispatcher(
      map,
      clickHandlersFor(mapLayers, { map, chooser }),
      chooser.chooseNothing,
      // Over a photo or another map no layer draws the parcel areas, so the parcel under the
      // tap is looked up on the tap itself. From zoom 14 on, where the boundary areas end.
      (tap) => (parcelAreasHidden(map) ? parcelUnderTap(map, tap) : undefined),
    );
  }, [map, chooser]);

  // MapLibre's CSS sets position: relative on its container and beats Tailwind's
  // layered utilities, so the positioning lives on a wrapper MapLibre never touches.
  return (
    <div className="absolute inset-0" data-testid="map">
      <div ref={container} className="size-full" />
    </div>
  );
}
