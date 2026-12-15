import type { Map as MapLibreMap } from "maplibre-gl";
import { type ReactNode, useCallback, useMemo, useState } from "react";
import { FilterChips } from "../map/FilterChips";
import { failedLayer } from "../map/layerChoice";
import { LayerNotice } from "../map/LayerNotice";
import { mapLayers } from "../map/layers";
import { LayersControl } from "../map/LayersControl";
import { MapShell } from "../map/MapShell";
import { MapView } from "../map/MapView";
import { applyParcelFilter } from "../map/layers/parcels";
import type { SheetControls } from "../map/layers/types";
import { NO_FILTER, type ParcelFilter } from "../map/parcelFilter";
import { parcelFromUrl } from "../map/parcelUrl";
import { openParcel } from "../parcels/openParcel";
import { SearchBox } from "../parcels/SearchBox";

export default function MapPage() {
  const [sheetContent, setSheetContent] = useState<ReactNode>(null);
  const [map, setMap] = useState<MapLibreMap | null>(null);
  const [filter, setFilter] = useState<ParcelFilter>(NO_FILTER);
  const [failed, setFailed] = useState<string | null>(null);
  // Every failed tile reports, the notice names the layer once.
  const onSourceError = useCallback((sourceId: string) => {
    const layer = failedLayer(mapLayers, sourceId);
    if (layer !== null) setFailed(layer.label);
  }, []);
  const closeNotice = useCallback(() => setFailed(null), []);
  // Read before the map starts writing its view into the hash.
  const [viewInUrl] = useState(() => window.location.hash !== "");
  // Stable controls, so the map's click routing is built once.
  const sheet = useMemo<SheetControls>(
    () => ({
      open: (content) => setSheetContent(content),
      close: () => setSheetContent(null),
    }),
    [],
  );

  const onReady = useCallback(
    (ready: MapLibreMap) => {
      setMap(ready);
      // A shared URL brings its parcel. Without a view in the hash, show the parcel.
      const parcelId = parcelFromUrl(window.location.href);
      if (parcelId !== null) openParcel(ready, sheet, parcelId, { zoomTo: !viewInUrl });
    },
    [sheet, viewInUrl],
  );

  const changeFilter = useCallback(
    (next: ParcelFilter) => {
      setFilter(next);
      if (map !== null) applyParcelFilter(map, next);
    },
    [map],
  );

  return (
    <main>
      <h1 className="sr-only">Mapa parcel okresu Jičín</h1>
      <MapShell
        map={<MapView sheet={sheet} onReady={onReady} onSourceError={onSourceError} />}
        search={
          map === null ? undefined : (
            <>
              <SearchBox map={map} sheet={sheet} />
              <FilterChips filter={filter} onChange={changeFilter} />
            </>
          )
        }
        controls={map === null ? undefined : <LayersControl map={map} layers={mapLayers} />}
        notice={failed === null ? undefined : <LayerNotice label={failed} onClose={closeNotice} />}
        sheet={sheetContent === null ? undefined : sheetContent}
      />
    </main>
  );
}
