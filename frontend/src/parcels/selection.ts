import type { FilterSpecification, Map as MapLibreMap } from "maplibre-gl";
import { urlWithParcel } from "../map/parcelUrl";

/** The map layer that outlines the selected parcel, defined in map/layers/parcels.ts. */
export const SELECTED_PARCEL_LAYER = "parcels-selected";

/** Matches no parcel: RÚIAN ids are positive. */
export const NOTHING_SELECTED: FilterSpecification = ["==", ["id"], -1];

/**
 * Outlines the parcel on the map and puts it into the URL, or ends the selection.
 * A filter on one layer keeps the cost at one feature, whatever the zoom.
 */
export function selectParcel(map: MapLibreMap, parcelId: number | null): void {
  window.history.replaceState(
    window.history.state,
    "",
    urlWithParcel(window.location.href, parcelId),
  );
  // The map is gone when the page is left with a parcel selected.
  if (map.getLayer(SELECTED_PARCEL_LAYER) === undefined) return;
  map.setFilter(
    SELECTED_PARCEL_LAYER,
    parcelId === null ? NOTHING_SELECTED : ["==", ["id"], parcelId],
  );
}
