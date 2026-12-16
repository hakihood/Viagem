import { describe, expect, it } from "vitest";
import { okresView } from "./okresView";

describe("okres view", () => {
  it("lets the view go a little past the okres, never past the basemap", () => {
    // The bounds of the parcels of okres Jičín, measured after the full import.
    const view = okresView([15.1042, 50.2753, 15.7416, 50.547]);
    if (view === null) throw new Error("The okres has bounds");

    // The basemap reaches 0.15° past the okres (BasemapExtract on the server).
    expect(view.maxBounds[0][0]).toBeCloseTo(15.0042);
    expect(view.maxBounds[0][1]).toBeCloseTo(50.1753);
    expect(view.maxBounds[1][0]).toBeCloseTo(15.8416);
    expect(view.maxBounds[1][1]).toBeCloseTo(50.647);
    expect(view.bounds).toEqual([
      [15.1042, 50.2753],
      [15.7416, 50.547],
    ]);
  });

  it("keeps the view on the basemap file when it reaches less far", () => {
    // The header of the basemap file of the development server, read with pmtiles.
    const view = okresView(
      [15.1042, 50.2753, 15.7416, 50.547],
      [15.094231, 50.265296, 15.751563, 50.5569599],
    );
    if (view === null) throw new Error("The okres has bounds");

    expect(view.maxBounds).toEqual([
      [15.094231, 50.265296],
      [15.751563, 50.5569599],
    ]);
  });

  it("leaves the view free before the first import", () => {
    expect(okresView([0, 0, 0, 0])).toBeNull();
  });
});
