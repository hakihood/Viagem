import { featureFilter } from "@maplibre/maplibre-gl-style-spec";
import type { FilterSpecification, Map as MapLibreMap } from "maplibre-gl";
import type { ReactNode } from "react";
import { describe, expect, it, vi } from "vitest";
import type { ClickedFeature } from "../clickDispatcher";
import { parcels, showBlocks } from "./parcels";
import type { MapClickContext, OfferSelectionMode, ParcelFacts } from "./types";

// st. 11/4 in KÚ Jičín as its tile describes it, see tests/Fixtures/ruian.
const clicked: ClickedFeature = {
  id: 1_753_233_604,
  layer: { id: "parcels-fill" },
  properties: { number: "st. 11/4", area: 1, land_type: 13 },
};

function contextWith(selecting: boolean) {
  const sheet = { open: vi.fn<(content: ReactNode) => void>(), close: vi.fn<() => void>() };
  const offer: OfferSelectionMode = {
    isSelecting: () => selecting,
    toggle: vi.fn<(parcel: ParcelFacts) => void>(),
  };
  // The parcel layer hands the map on to the sheet and never calls it here.
  // oxlint-disable-next-line typescript/no-unsafe-type-assertion, typescript/no-unsafe-class-instance-assignment
  const map = {} as MapLibreMap;
  const context: MapClickContext = { map, sheet, offer };
  return { context, sheet, offer };
}

describe("a click on a parcel", () => {
  it("opens the parcel's detail", () => {
    const { context, sheet, offer } = contextWith(false);

    parcels.onClick?.(clicked, context, { lng: 15.35, lat: 50.43 });

    expect(sheet.open).toHaveBeenCalledOnce();
    expect(offer.toggle).not.toHaveBeenCalled();
  });

  it("selects the parcel for a nabídka k prodeji in selection mode, without opening the detail", () => {
    const { context, sheet, offer } = contextWith(true);

    parcels.onClick?.(clicked, context, { lng: 15.35, lat: 50.43 });

    expect(offer.toggle).toHaveBeenCalledWith({ id: 1_753_233_604, number: "st. 11/4", area: 1 });
    expect(sheet.open).not.toHaveBeenCalled();
  });
});

/** The number of a geometry type in a vector tile, https://github.com/mapbox/vector-tile-spec */
const POINT = 1;
const POLYGON = 3;
type GeometryType = typeof POINT | typeof POLYGON;

/** Whether a layer with this filter takes a parcel of a tile, as MapLibre's worker decides it. */
function takes(
  filter: FilterSpecification | undefined,
  type: GeometryType,
  id = clicked.id,
): boolean {
  const feature = { id, type, properties: clicked.properties };
  return featureFilter(filter, "filter").filter({ zoom: 16 }, feature);
}

function layersThatTake(type: GeometryType): string[] {
  return parcels.layers
    .filter((layer) => takes("filter" in layer ? layer.filter : undefined, type))
    .map((layer) => layer.id);
}

// MapLibre's worker prepares every feature a filter lets through, seen or not. With all
// 271 714 parcels that decides how fast the map shows up.
describe("the parcels the map prepares before anyone selects anything", () => {
  it("are the visible fill and outline only", () => {
    expect(layersThatTake(POLYGON)).toEqual(["parcels-fill", "parcels-outline"]);
  });

  it("have their points used for the number only", () => {
    expect(layersThatTake(POINT)).toEqual(["parcels-number"]);
  });
});

describe("the outline of blocks of contiguous farmland", () => {
  it("goes around the parcels of the blocks and no other", () => {
    const setFilter = vi.fn<MapLibreMap["setFilter"]>();

    showBlocks({ setFilter }, [1_753_233_604, 1_761_072_604]);

    const [layer, filter] = setFilter.mock.lastCall ?? [];
    expect(layer).toBe("parcels-block");
    expect(takes(filter ?? undefined, POLYGON, 1_761_072_604)).toBe(true);
    expect(takes(filter ?? undefined, POLYGON, 1_761_771_604)).toBe(false);
  });

  it("disappears with no blocks", () => {
    const setFilter = vi.fn<MapLibreMap["setFilter"]>();

    showBlocks({ setFilter }, []);

    expect(takes(setFilter.mock.lastCall?.[1] ?? undefined, POLYGON)).toBe(false);
  });
});
