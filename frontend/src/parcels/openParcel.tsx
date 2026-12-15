import type { Map as MapLibreMap } from "maplibre-gl";
import type { SheetControls } from "../map/layers/types";
import { ParcelSheet } from "./ParcelSheet";

/**
 * Opens the detail of a parcel in the bottom sheet. The key makes a newly opened parcel
 * replace the sheet of the previous one, so its selection ends first.
 */
export function openParcel(
  map: MapLibreMap,
  sheet: SheetControls,
  parcelId: number,
  { zoomTo = false }: { zoomTo?: boolean } = {},
): void {
  sheet.open(
    <ParcelSheet
      key={parcelId}
      parcelId={parcelId}
      map={map}
      zoomTo={zoomTo}
      onClose={sheet.close}
    />,
  );
}
