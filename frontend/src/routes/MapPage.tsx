import type { Map as MapLibreMap } from "maplibre-gl";
import {
  lazy,
  Suspense,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from "react";
import { AdminContext } from "../admin/AdminContext";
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
import { AdminLinksFor } from "../admin/AdminLinks";
import { ZoomControl } from "../map/ZoomControl";
import { LayersControl } from "../map/LayersControl";
import { Legend } from "../map/Legend";
import { MapShell } from "../map/MapShell";
import { applyParcelFilter, parcelFeature, showOfferParcels } from "../map/layers/parcels";
import { type MapMode, type MapModeStore, useMapMode } from "../map/mapMode";
import { NO_FILTER, type ParcelFilter } from "../map/parcelFilter";
import { fetchOkresView } from "../map/okresView";
import { parcelFromUrl } from "../map/parcelUrl";
import { fetchParcel } from "../parcels/api";
import { ParcelSheet } from "../parcels/ParcelSheet";
import { SearchBox } from "../parcels/SearchBox";
import { OfferPanel } from "../offers/OfferPanel";

// Only the admin downloads the admin tools.
const AdminMapTools = lazy(async () => import("../admin/AdminMapTools"));
const SelectionPanel = lazy(async () => import("../admin/SelectionPanel"));
const SelectionTools = lazy(async () => import("../admin/SelectionTools"));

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
  // The admin works on the same map. The admin attributes go on about 145 000 parcels as feature
  // state, which makes every new tile slower, so they load only once an admin filter needs them.
  const { session, reload } = useAdminSession();
  const admin = session?.username !== null && session?.username !== undefined;

  // One owner of what choosing a parcel means, whichever way it is chosen.
  const { mode, store } = useMapMode(admin, { parcelFacts });
  useEffect(() => {
    if (map === null) return;
    const selected = mode.kind === "offer" && !mode.sent ? mode.selection : [];
    showOfferParcels(
      map,
      selected.map((parcel) => parcel.id),
    );
  }, [map, mode]);

  // A shared URL brings its parcel, chosen once the map is ready and it is known whether an
  // admin chooses it. Without a view in the hash, the detail zooms to the parcel.
  const urlChosen = useRef(false);
  useEffect(() => {
    if (map === null || session === null || urlChosen.current) return;
    urlChosen.current = true;
    const parcelId = parcelFromUrl(window.location.href);
    if (parcelId !== null) store.choose({ id: parcelId }, "url", { zoomTo: !viewInUrl });
  }, [map, session, store, viewInUrl]);
  const [adminFilter, setAdminFilter] = useState<AdminFilter>(NO_ADMIN_FILTER);
  const adminMatch = useMemo(
    () => (admin ? adminMatchExpression(adminFilter) : null),
    [admin, adminFilter],
  );
  const filteringAsAdmin = adminMatch !== null;
  const attributesWanted = filteringAsAdmin;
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

  return (
    <AdminContext value={admin ? session.csrfToken : null}>
      <main>
        <h1 className="sr-only">Mapa parcel okresu Jičín</h1>
        <MapShell
          map={
            mapWanted && (
              <Suspense>
                <MapView chooser={store} onReady={setMap} onSourceError={onSourceError} />
              </Suspense>
            )
          }
          search={
            <>
              <SearchBox map={map} chooser={store} />
              <FilterChips filter={filter} onChange={setFilter} />
            </>
          }
          controls={
            <>
              <div className="flex flex-col border-y border-black/10 py-1">
                <Legend />
                {map !== null && <LayersControl map={map} layers={mapLayers} />}
              </div>
              {mode.kind === "browse" && (
                <button
                  type="button"
                  onClick={store.startOffer}
                  className="min-h-12 w-full cursor-pointer rounded-lg bg-ink px-5 font-medium text-paper hover:bg-ink/85"
                >
                  Nabídnout k prodeji
                </button>
              )}
              {admin && map !== null && (
                <Suspense>
                  <AdminMapTools
                    map={map}
                    filter={adminFilter}
                    onChange={setAdminFilter}
                    onSelect={mode.kind === "browse" ? store.startCampaignSelection : undefined}
                  />
                </Suspense>
              )}
            </>
          }
          notice={
            failed === null ? undefined : <LayerNotice label={failed} onClose={closeNotice} />
          }
          panel={
            map === null || panelKey(mode) === undefined ? undefined : (
              <ModePanel mode={mode} store={store} map={map} />
            )
          }
          panelKey={panelKey(mode)}
          zoom={map === null ? undefined : <ZoomControl map={map} />}
          bottom={
            admin && map !== null && mode.kind !== "offer" ? (
              <Suspense>
                <SelectionTools
                  map={map}
                  csrfToken={session?.csrfToken ?? ""}
                  mode={mode}
                  store={store}
                />
              </Suspense>
            ) : undefined
          }
          topRight={<AdminLinksFor tone="map" session={session} reload={reload} />}
        />
      </main>
    </AdminContext>
  );
}

/** Number and výměra of a parcel chosen by search, which knows only its id. */
async function parcelFacts(id: number): Promise<{ number: string; area: number }> {
  const { number, area } = await fetchParcel(id, new AbortController().signal);
  return { number, area };
}

function panelKey(mode: MapMode): string | undefined {
  if (mode.kind === "browse") return mode.parcel === null ? undefined : `parcel-${mode.parcel.id}`;
  return mode.kind;
}

/** What the right panel shows in each mode. Nothing is kept for later. */
function ModePanel({ mode, store, map }: { mode: MapMode; store: MapModeStore; map: MapLibreMap }) {
  const csrfToken = useContext(AdminContext);
  if (mode.kind === "offer")
    return (
      <OfferPanel
        selection={mode.selection}
        onShareChange={store.changeShare}
        onRemove={store.removeFromOffer}
        onClose={store.close}
        onSent={store.markOfferSent}
      />
    );
  if (mode.kind === "campaignSelection")
    return (
      <Suspense fallback={<output>Načítám výběr…</output>}>
        <SelectionPanel csrfToken={csrfToken ?? ""} onClose={store.close} />
      </Suspense>
    );
  if (mode.parcel === null) return null;
  return (
    <ParcelSheet
      key={mode.parcel.id}
      parcelId={mode.parcel.id}
      map={map}
      zoomTo={mode.parcel.zoomTo}
      onClose={store.close}
    />
  );
}
