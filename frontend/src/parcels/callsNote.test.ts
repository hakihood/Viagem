import { describe, expect, it } from "vitest";
import { callsNote } from "./callsNote";

describe("callsNote", () => {
  it("says nothing when the count of calls is unknown", () => {
    expect(callsNote({ callsMade: null, callLimit: null, callsAsOf: null })).toBe("");
  });

  it("says when the count was read, because a kept answer is up to 24 hours old", () => {
    expect(
      callsNote({ callsMade: 3, callLimit: 500, callsAsOf: "2026-12-15T10:00:00+01:00" }),
    ).toBe(" Zbývá 497 z 500 volání, stav k 15. 12. 2026 10:00.");
  });

  it("states the calls used when the limit is unknown", () => {
    expect(
      callsNote({ callsMade: 3, callLimit: null, callsAsOf: "2026-12-15T10:00:00+01:00" }),
    ).toBe(" Klíč v aktuálním období použil 3 volání, stav k 15. 12. 2026 10:00.");
  });

  it("never shows less than none left", () => {
    expect(callsNote({ callsMade: 501, callLimit: 500, callsAsOf: null })).toBe(
      " Zbývá 0 z 500 volání.",
    );
  });
});
