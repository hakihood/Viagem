import { describe, expect, it, vi } from "vitest";
import { type CampaignPicks, createMapMode } from "./mapMode";

// st. 11/4 in KÚ Jičín as its tile describes it, see tests/Fixtures/ruian.
const parcel = { id: 1_753_233_604, number: "st. 11/4", area: 1 };
const facts = { number: parcel.number, area: parcel.area };

function store({ admin = false } = {}) {
  const created = createMapMode({ parcelFacts: async () => facts });
  created.setAdmin(admin);
  return created;
}

function picks(): CampaignPicks {
  return { add: vi.fn<(id: number) => void>(), toggle: vi.fn<(id: number) => void>() };
}

describe("choosing a parcel", () => {
  it("opens its detail while browsing", () => {
    const mode = store();

    mode.choose({ id: parcel.id }, "url", { zoomTo: true });

    expect(mode.getMode()).toEqual({ kind: "browse", parcel: { id: parcel.id, zoomTo: true } });
  });

  it("starts the admin's selection with the parcel instead of its detail", () => {
    const mode = store({ admin: true });
    const registered = picks();

    mode.choose({ id: parcel.id }, "url");
    mode.registerCampaignPicks(registered);

    expect(mode.getMode()).toEqual({ kind: "campaignSelection" });
    expect(registered.add).toHaveBeenCalledWith(parcel.id);
  });

  it("toggles it in an offer on a map tap, while search only adds it", async () => {
    const mode = store();
    mode.startOffer();

    mode.choose(parcel, "map");
    mode.choose(parcel, "map");
    mode.choose({ id: parcel.id }, "search");
    mode.choose({ id: parcel.id }, "search");
    await new Promise((resolve) => setTimeout(resolve));
    mode.choose({ ...parcel, number: null }, "map");

    expect(mode.getMode()).toEqual({
      kind: "offer",
      selection: [{ ...parcel, share: "" }],
      sent: false,
    });
  });

  it("closes a sent offer and opens the parcel's detail", () => {
    const mode = store();
    mode.startOffer();
    mode.markOfferSent();

    mode.choose(parcel, "map");

    expect(mode.getMode()).toEqual({ kind: "browse", parcel: { id: parcel.id, zoomTo: false } });
  });

  it("toggles it in the admin's selection on a map tap, while search only adds it", () => {
    const mode = store({ admin: true });
    const registered = picks();
    mode.startCampaignSelection();
    mode.registerCampaignPicks(registered);

    mode.choose(parcel, "map");
    mode.choose({ id: parcel.id }, "search");

    expect(registered.toggle).toHaveBeenCalledWith(parcel.id);
    expect(registered.add).toHaveBeenCalledWith(parcel.id);
  });
});

describe("a tap on no parcel", () => {
  it("closes the detail while browsing and does nothing in other modes", () => {
    const browsing = store();
    browsing.choose(parcel, "map");
    browsing.chooseNothing();
    const offering = store();
    offering.startOffer();
    offering.choose(parcel, "map");
    offering.chooseNothing();

    expect(browsing.getMode()).toEqual({ kind: "browse", parcel: null });
    expect(offering.getMode()).toMatchObject({ kind: "offer", selection: [{ id: parcel.id }] });
  });
});

describe("removing a parcel from the offer's list", () => {
  it("takes out only that parcel", () => {
    const mode = store();
    mode.startOffer();
    mode.choose(parcel, "map");

    mode.removeFromOffer(parcel.id);

    expect(mode.getMode()).toEqual({ kind: "offer", selection: [], sent: false });
  });
});

describe("logging out on the map", () => {
  it("ends the admin's selection, so a tap opens the detail as for the public", () => {
    const mode = store({ admin: true });
    mode.choose(parcel, "map");

    mode.setAdmin(false);
    const afterLogout = mode.getMode();
    mode.choose(parcel, "map");

    expect(afterLogout).toEqual({ kind: "browse", parcel: null });
    expect(mode.getMode()).toEqual({ kind: "browse", parcel: { id: parcel.id, zoomTo: false } });
  });
});

describe("starting and closing a mode", () => {
  it("starts only from browse and closes back to browse with nothing open", () => {
    const mode = store({ admin: true });
    mode.startOffer();
    mode.startCampaignSelection();
    const offering = mode.getMode().kind;

    mode.close();

    expect(offering).toBe("offer");
    expect(mode.getMode()).toEqual({ kind: "browse", parcel: null });
  });
});
