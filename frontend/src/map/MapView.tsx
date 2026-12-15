import "maplibre-gl/dist/maplibre-gl.css";
import { Map as MapLibreMap, setWorkerUrl } from "maplibre-gl";
// MapLibre looks for its worker next to its own module, which bundling breaks,
// so Vite bundles the worker and we hand MapLibre its URL.
import workerUrl from "maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url";
import { useEffect, useRef } from "react";
import { createClickDispatcher, type LayerClickHandler } from "./clickDispatcher";
import { buildStyle, mapLayers } from "./layers";

setWorkerUrl(workerUrl);

/** Roughly the centre of okres Jičín, as [longitude, latitude]. */
const INITIAL_CENTER: [number, number] = [15.4, 50.43];
const INITIAL_ZOOM = 9;

interface MapViewProps {
  onLayerClick?: Partial<Record<string, LayerClickHandler>>;
  onNothingClicked?: () => void;
}

const NO_HANDLERS: Partial<Record<string, LayerClickHandler>> = {};

export function MapView({ onLayerClick = NO_HANDLERS, onNothingClicked }: MapViewProps) {
  const container = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const element = container.current;
    if (element === null) throw new Error("Map container is not mounted");

    const map = new MapLibreMap({
      container: element,
      style: buildStyle(mapLayers),
      center: INITIAL_CENTER,
      zoom: INITIAL_ZOOM,
      attributionControl: { compact: true },
    });
    const stopDispatching = createClickDispatcher(map, onLayerClick, onNothingClicked);

    return () => {
      stopDispatching();
      map.remove();
    };
  }, [onLayerClick, onNothingClicked]);

  return <div ref={container} className="absolute inset-0" data-testid="map" />;
}
