import type { Map as MapLibreMap } from "maplibre-gl";
import {
  lazy,
  type ReactNode,
  Suspense,
  useCallback,
  useEffect,
  useMemo,
  useRef,
  useState,
} from "react";
import { AdminContext } from "../admin/AdminContext";
import {
  adminAttributesWanted,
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
import {
  applyParcelFilter,
  parcelFeature,
  parcelMatch,
  showOfferParcels,
} from "../map/layers/parcels";
import type { OfferSelectionMode, SheetControls } from "../map/layers/types";
import { ThreeDControl } from "../map/ThreeDControl";
import { NO_FILTER, type ParcelFilter } from "../map/parcelFilter";
import { fetchOkresView } from "../map/okresView";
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

// Only the admin downloads the admin tools.
const AdminMapTools = lazy(async () => import("../admin/AdminMapTools"));
const SelectionPanel = lazy(async () => import("../admin/SelectionPanel"));

// MapLibre is most of the page's JavaScript. The controls around the map render without
// waiting for it, so the page shows its content as soon as its own small chunk is in.
const MapView = lazy(async () =>
  import("../map/MapView").then((module) => ({ default: module.MapView })),
);

export default function MapPage() {
  // MapLibre starts loading only once the controls are on screen, so the first paint never
  // waits for it. The view of the okres is asked for meanwhile, so the map starts with it.
  const [mapWanted, setMapWanted] = useState(false);
  useEffect(() => {
    void fetchOkresView();
    let timer: ReturnType<typeof setTimeout> | undefined;
    const frame = requestAnimationFrame(() => {
      timer = setTimeout(() => setMapWanted(true));
    });
    return () => {
      cancelAnimationFrame(frame);
      clearTimeout(timer);
    };
  }, []);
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
  // The admin's selection of parcels, whose panel takes the clicks while it is open.
  const [picking, setPicking] = useState(false);
  const pick = useRef<((parcelId: number) => void) | null>(null);
  // The selection mode must keep its identity, so it reads the mode from a ref.
  const selecting = useRef(false);
  useEffect(() => {
    selecting.current = selection !== null && !offerSent;
  }, [selection, offerSent]);
  const offer = useMemo<OfferSelectionMode>(
    () => ({
      isSelecting: () => selecting.current || pick.current !== null,
      toggle: (parcel) => {
        const { id, number, area } = parcel;
        if (pick.current !== null) pick.current(id);
        else if (number !== null)
          setSelection((current) => toggleParcel(current ?? EMPTY_SELECTION, { id, number, area }));
      },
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
  const startPicking = useCallback(() => {
    setPicking(true);
    sheet.close();
  }, [sheet]);
  const takeClicks = useCallback((handler: ((parcelId: number) => void) | null) => {
    pick.current = handler;
  }, []);
  const endPicking = useCallback(() => setPicking(false), []);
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

  // The admin works on the same map. The admin attributes go on about 145 000 parcels as feature
  // state, which makes every new tile slower, so they load only once an admin filter needs them.
  const { session } = useAdminSession();
  const admin = session?.username !== null && session?.username !== undefined;
  const [adminFilter, setAdminFilter] = useState<AdminFilter>(NO_ADMIN_FILTER);
  const adminMatch = useMemo(
    () => (admin ? adminMatchExpression(adminFilter) : null),
    [admin, adminFilter],
  );
  const filteringAsAdmin = adminMatch !== null;
  // Price 3D reads the prices from the same attributes, so they load while it is on.
  const [priceHeights, setPriceHeights] = useState(false);
  const attributesWanted = adminAttributesWanted({
    filtering: filteringAsAdmin,
    priceHeights: admin && priceHeights,
  });
  const mapWithAttributes = useRef<MapLibreMap | null>(null);
  useEffect(() => {
    if (map === null || !attributesWanted || mapWithAttributes.current === map) return undefined;
    let current = true;
    fetchAttributes().then(
      (attributes) => {
        if (!current) return;
        for (const [id, state] of parcelStates(attributes))
          map.setFeatureState(parcelFeature(id), state);
        mapWithAttributes.current = map;
      },
      () => undefined,
    );
    return () => {
      current = false;
    };
  }, [map, attributesWanted]);

  // Chips can be on before the map is ready, so the filter is applied once it is.
  useEffect(() => {
    if (map !== null) applyParcelFilter(map, filter, adminMatch);
  }, [map, filter, adminMatch]);

  const match = useMemo(
    () => parcelMatch(filter, admin ? adminMatchExpression(adminFilter) : null),
    [filter, admin, adminFilter],
  );

  return (
    <AdminContext value={admin ? session.csrfToken : null}>
      <main>
        <h1 className="sr-only">Mapa parcel okresu Jičín</h1>
        <MapShell
          map={
            mapWanted && (
              <Suspense>
                <MapView
                  sheet={sheet}
                  onReady={onReady}
                  onSourceError={onSourceError}
                  offer={offer}
                />
              </Suspense>
            )
          }
          search={
            <>
              <SearchBox map={map} sheet={sheet} />
              <FilterChips filter={filter} onChange={setFilter} />
            </>
          }
          controls={
            <>
              {admin && map !== null && (
                <Suspense>
                  <AdminMapTools
                    map={map}
                    filter={adminFilter}
                    onChange={setAdminFilter}
                    onSelect={picking || selection !== null ? undefined : startPicking}
                  />
                </Suspense>
              )}
              <Legend />
              {map !== null && (
                <ThreeDControl
                  map={map}
                  match={match}
                  admin={admin}
                  onPriceHeights={setPriceHeights}
                />
              )}
              {map !== null && <LayersControl map={map} layers={mapLayers} />}
              {selection === null && !picking && (
                <button
                  type="button"
                  onClick={startOffer}
                  className="min-h-11 self-end rounded-full bg-ink px-5 font-medium text-paper shadow-lg"
                >
                  Nabídnout k prodeji
                </button>
              )}
            </>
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
            ) : picking && map !== null ? (
              <Suspense fallback={<output>Načítám výběr…</output>}>
                <SelectionPanel
                  map={map}
                  csrfToken={session?.csrfToken ?? ""}
                  onPick={takeClicks}
                  onClose={endPicking}
                />
              </Suspense>
            ) : sheetContent === null ? undefined : (
              sheetContent
            )
          }
        />
      </main>
    </AdminContext>
  );
}
