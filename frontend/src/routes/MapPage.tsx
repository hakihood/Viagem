import type { Map as MapLibreMap } from "maplibre-gl";
import { type ReactNode, useCallback, useEffect, useMemo, useRef, useState } from "react";
import { AdminContext } from "../admin/AdminContext";
import { AdminMapTools } from "../admin/AdminMapTools";
import {
  adminMatchExpression,
  type AdminFilter,
  NO_ADMIN_FILTER,
  parcelStates,
} from "../admin/adminFilter";
import { fetchAttributes } from "../admin/insightApi";
import { useAdminSession } from "../admin/useAdminSession";
import { FilterChips } from "../map/FilterChips";
import { failedLayer } from "../map/layerChoice";
import { LayerNotice } from "../map/LayerNotice";
import { mapLayers } from "../map/layers";
import { LayersControl } from "../map/LayersControl";
import { Legend } from "../map/Legend";
import { MapShell } from "../map/MapShell";
import { MapView } from "../map/MapView";
import { applyParcelFilter, parcelFeature, showOfferParcels } from "../map/layers/parcels";
import type { OfferSelectionMode, SheetControls } from "../map/layers/types";
import { NO_FILTER, type ParcelFilter } from "../map/parcelFilter";
import { parcelFromUrl } from "../map/parcelUrl";
import { openParcel } from "../parcels/openParcel";
import { SearchBox } from "../parcels/SearchBox";
import { OfferPanel } from "../offers/OfferPanel";
import {
  EMPTY_SELECTION,
  type OfferSelection,
  setShare,
  toggleParcel,
} from "../offers/offerSelection";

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

  // The nabídka k prodeji: null when the map is not selecting parcels.
  const [selection, setSelection] = useState<OfferSelection | null>(null);
  const [offerSent, setOfferSent] = useState(false);
  // The selection mode must keep its identity, so it reads the mode from a ref.
  const selecting = useRef(false);
  useEffect(() => {
    selecting.current = selection !== null && !offerSent;
  }, [selection, offerSent]);
  const offer = useMemo<OfferSelectionMode>(
    () => ({
      isSelecting: () => selecting.current,
      toggle: (parcel) =>
        setSelection((current) => toggleParcel(current ?? EMPTY_SELECTION, parcel)),
    }),
    [],
  );
  useEffect(() => {
    if (map !== null)
      showOfferParcels(map, offerSent ? [] : (selection ?? []).map((parcel) => parcel.id));
  }, [map, selection, offerSent]);

  const startOffer = useCallback(() => {
    setOfferSent(false);
    setSelection(EMPTY_SELECTION);
    sheet.close();
  }, [sheet]);
  const changeShare = useCallback(
    (id: number, share: string) =>
      setSelection((current) => setShare(current ?? EMPTY_SELECTION, id, share)),
    [],
  );
  const offerSentNow = useCallback(() => setOfferSent(true), []);
  const endOffer = useCallback(() => {
    setSelection(null);
    setOfferSent(false);
  }, []);

  const onReady = useCallback(
    (ready: MapLibreMap) => {
      setMap(ready);
      // A shared URL brings its parcel. Without a view in the hash, show the parcel.
      const parcelId = parcelFromUrl(window.location.href);
      if (parcelId !== null) openParcel(ready, sheet, parcelId, { zoomTo: !viewInUrl });
    },
    [sheet, viewInUrl],
  );

  // The admin works on the same map, with the admin attributes as feature state.
  const { session } = useAdminSession();
  const admin = session?.username !== null && session?.username !== undefined;
  const [adminFilter, setAdminFilter] = useState<AdminFilter>(NO_ADMIN_FILTER);
  useEffect(() => {
    if (map === null || !admin) return undefined;
    let current = true;
    fetchAttributes().then(
      (attributes) => {
        if (!current) return;
        for (const [id, state] of parcelStates(attributes))
          map.setFeatureState(parcelFeature(id), state);
      },
      () => undefined,
    );
    return () => {
      current = false;
    };
  }, [map, admin]);

  useEffect(() => {
    if (map !== null)
      applyParcelFilter(map, filter, admin ? adminMatchExpression(adminFilter) : null);
  }, [map, filter, admin, adminFilter]);

  return (
    <AdminContext value={admin}>
      <main>
        <h1 className="sr-only">Mapa parcel okresu Jičín</h1>
        <MapShell
          map={
            <MapView sheet={sheet} onReady={onReady} onSourceError={onSourceError} offer={offer} />
          }
          search={
            map === null ? undefined : (
              <>
                <SearchBox map={map} sheet={sheet} />
                <FilterChips filter={filter} onChange={setFilter} />
              </>
            )
          }
          controls={
            map !== null && (
              <>
                {admin && (
                  <AdminMapTools map={map} filter={adminFilter} onChange={setAdminFilter} />
                )}
                <Legend />
                <LayersControl map={map} layers={mapLayers} />
                {selection === null && (
                  <button
                    type="button"
                    onClick={startOffer}
                    className="min-h-11 self-end rounded-full bg-ink px-5 font-medium text-paper shadow-lg"
                  >
                    Nabídnout k prodeji
                  </button>
                )}
              </>
            )
          }
          notice={
            failed === null ? undefined : <LayerNotice label={failed} onClose={closeNotice} />
          }
          sheet={
            selection !== null ? (
              <OfferPanel
                selection={selection}
                onShareChange={changeShare}
                onClose={endOffer}
                onSent={offerSentNow}
              />
            ) : sheetContent === null ? undefined : (
              sheetContent
            )
          }
        />
      </main>
    </AdminContext>
  );
}
