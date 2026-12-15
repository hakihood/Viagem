import type { Map as MapLibreMap } from "maplibre-gl";
import type { ReactNode } from "react";
import { describe, expect, it, vi } from "vitest";
import type { ClickedFeature } from "../clickDispatcher";
import { parcels } from "./parcels";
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

    parcels.onClick?.(clicked, context);

    expect(sheet.open).toHaveBeenCalledOnce();
    expect(offer.toggle).not.toHaveBeenCalled();
  });

  it("selects the parcel for a nabídka k prodeji in selection mode, without opening the detail", () => {
    const { context, sheet, offer } = contextWith(true);

    parcels.onClick?.(clicked, context);

    expect(offer.toggle).toHaveBeenCalledWith({ id: 1_753_233_604, number: "st. 11/4", area: 1 });
    expect(sheet.open).not.toHaveBeenCalled();
  });
});
