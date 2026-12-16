import type { Map as MapLibreMap } from "maplibre-gl";
import { describe, expect, it, vi } from "vitest";
import type { ClickedFeature } from "../clickDispatcher";
import { tapArea, zoomToArea } from "./boundaries";

describe("tapping an obec or katastrální území", () => {
  it("zooms the map to the whole area from the extent in its tile feature", () => {
    const fitBounds = vi.fn<MapLibreMap["fitBounds"]>();
    // The extent of KÚ Jičín as the tiles of the RÚIAN data of 30. 11. 2026 carry it:
    // west, south, east, north in degrees.
    const extent = {
      west: 15.3284217503389,
      south: 50.4183507907346,
      east: 15.402589605109343,
      north: 50.45979273122124,
    };
    const feature: ClickedFeature = { layer: { id: "cadastral-areas-target" }, properties: extent };

    zoomToArea(feature, { fitBounds });

    expect(fitBounds).toHaveBeenCalledWith(
      [
        [extent.west, extent.south],
        [extent.east, extent.north],
      ],
      expect.objectContaining({ padding: expect.any(Number) }),
    );
  });

  it("leaves the map alone for a feature without an extent", () => {
    const fitBounds = vi.fn<MapLibreMap["fitBounds"]>();

    zoomToArea({ layer: { id: "cadastral-areas-target" }, properties: {} }, { fitBounds });

    expect(fitBounds).not.toHaveBeenCalled();
  });
});

describe("tapping a katastrální území that is already in view", () => {
  const extent = { west: 15.3, south: 50.4, east: 15.4, north: 50.46 };
  const feature: ClickedFeature = { layer: { id: "cadastral-areas-target" }, properties: extent };
  const tap = { lng: 15.35, lat: 50.43 };

  function fakeMap(zoom: number, fittedZoom: number) {
    return {
      getZoom: () => zoom,
      cameraForBounds: () => ({ zoom: fittedZoom }),
      fitBounds: vi.fn<MapLibreMap["fitBounds"]>(),
      easeTo: vi.fn<MapLibreMap["easeTo"]>(),
    };
  }

  it("zooms to the area while it is clearly larger than the view", () => {
    const map = fakeMap(11, 13);
    const openUnder = vi.fn<(at: typeof tap) => boolean>();

    tapArea(feature, map, tap, openUnder);

    expect(map.fitBounds).toHaveBeenCalledOnce();
    expect(openUnder).not.toHaveBeenCalled();
  });

  it("opens the parcel under the tap instead of fitting the same area again", () => {
    const map = fakeMap(13, 13.2);
    const openUnder = vi.fn<(at: typeof tap) => boolean>(() => true);

    tapArea(feature, map, tap, openUnder);

    expect(openUnder).toHaveBeenCalledWith(tap);
    expect(map.fitBounds).not.toHaveBeenCalled();
    expect(map.easeTo).not.toHaveBeenCalled();
  });

  it("zooms in on the tap when no parcel is under it", () => {
    const map = fakeMap(13, 13.2);

    tapArea(feature, map, tap, () => false);

    expect(map.fitBounds).not.toHaveBeenCalled();
    expect(map.easeTo).toHaveBeenCalledWith({ center: [tap.lng, tap.lat], zoom: 15 });
  });

  it("does not look for a parcel while the view is too far out for them", () => {
    const map = fakeMap(11, 11.2);
    const openUnder = vi.fn<(at: typeof tap) => boolean>();

    tapArea(feature, map, tap, openUnder);

    expect(openUnder).not.toHaveBeenCalled();
    expect(map.easeTo).toHaveBeenCalledWith({ center: [tap.lng, tap.lat], zoom: 13 });
  });
});
