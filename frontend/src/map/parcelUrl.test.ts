import { describe, expect, it } from "vitest";
import { parcelFromUrl, urlWithParcel } from "./parcelUrl";

describe("selected parcel in the URL", () => {
  it("keeps the map view in the hash when a parcel is selected", () => {
    expect(urlWithParcel("http://localhost/mapa#16/50.436/15.3507", 1_753_233_604)).toBe(
      "http://localhost/mapa?parcela=1753233604#16/50.436/15.3507",
    );
  });

  it("drops only the parcel when the selection ends", () => {
    expect(urlWithParcel("http://localhost/mapa?parcela=1753233604&x=1#16/50/15", null)).toBe(
      "http://localhost/mapa?x=1#16/50/15",
    );
  });

  it("reads back the parcel of a shared URL", () => {
    expect(parcelFromUrl("http://localhost/mapa?parcela=1753233604#16/50.436/15.3507")).toBe(
      1_753_233_604,
    );
  });

  it("ignores a parcel that is not a RÚIAN id", () => {
    expect(parcelFromUrl("http://localhost/mapa")).toBeNull();
    expect(parcelFromUrl("http://localhost/mapa?parcela=abc")).toBeNull();
    expect(parcelFromUrl("http://localhost/mapa?parcela=-5")).toBeNull();
    expect(parcelFromUrl("http://localhost/mapa?parcela=1.5")).toBeNull();
  });
});
