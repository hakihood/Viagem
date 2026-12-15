import type { Map as MapLibreMap } from "maplibre-gl";
import { describe, expect, it, vi } from "vitest";
import type { ClickedFeature } from "../clickDispatcher";
import { zoomToArea } from "./boundaries";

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
