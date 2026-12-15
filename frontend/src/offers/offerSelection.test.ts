import { describe, expect, it } from "vitest";
import {
  EMPTY_SELECTION,
  isReadyToSend,
  parseShare,
  setShare,
  toggleParcel,
  totalArea,
} from "./offerSelection";

// Real parcels of KÚ Jičín from the RÚIAN excerpt in tests/Fixtures/ruian.
const field = { id: 1_762_045_604, number: "1726/1", area: 36_467 };
const building = { id: 1_753_233_604, number: "st. 11/4", area: 1 };

describe("selecting parcels for a nabídka k prodeji", () => {
  it("adds a parcel on the first click and removes it on the second", () => {
    const one = toggleParcel(EMPTY_SELECTION, field);
    const two = toggleParcel(one, building);

    expect(two.map((parcel) => parcel.id)).toEqual([field.id, building.id]);
    expect(toggleParcel(two, field).map((parcel) => parcel.id)).toEqual([building.id]);
  });

  it("sums the výměra of the selected parcels", () => {
    const selection = toggleParcel(toggleParcel(EMPTY_SELECTION, field), building);

    expect(totalArea(selection)).toBe(36_468);
  });

  it("keeps the podíl typed for each parcel", () => {
    const selection = setShare(toggleParcel(EMPTY_SELECTION, field), field.id, "1/4");

    expect(selection[0]?.share).toBe("1/4");
  });

  it("is ready to send with at least one parcel and every podíl valid", () => {
    const selection = toggleParcel(EMPTY_SELECTION, field);

    expect(isReadyToSend(EMPTY_SELECTION)).toBe(false);
    expect(isReadyToSend(selection)).toBe(true);
    expect(isReadyToSend(setShare(selection, field.id, "5/4"))).toBe(false);
  });
});

describe("a spoluvlastnický podíl", () => {
  it.each([
    ["", { valid: true, share: null }],
    ["1/4", { valid: true, share: "1/4" }],
    [" 2 / 3 ", { valid: true, share: "2/3" }],
    ["1/1", { valid: true, share: null }],
    ["5/4", { valid: false }],
    ["0/4", { valid: false }],
    ["půlka", { valid: false }],
    ["1/0", { valid: false }],
  ])("reads %j", (text, expected) => {
    expect(parseShare(text)).toEqual(expected);
  });
});
