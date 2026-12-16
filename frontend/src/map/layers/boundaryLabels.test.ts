import { describe, expect, it } from "vitest";
import { boundaries } from "./boundaries";
import { boundaryLabels } from "./boundaryLabels";

/** The okres fits a 375 px wide phone at about this zoom. The tiles start at zoom 8. */
const WHOLE_DISTRICT_ON_A_PHONE = 8.7;

describe("the whole district view", () => {
  it.each(["cadastral-areas-label", "municipalities-label"])("names with %s", (id) => {
    const layer = boundaryLabels.layers.find((candidate) => candidate.id === id);

    expect(layer?.minzoom ?? 0).toBeLessThanOrEqual(WHOLE_DISTRICT_ON_A_PHONE);
  });

  it("draws the boundaries of the katastrální území", () => {
    const layer = boundaries.layers.find(({ id }) => id === "cadastral-areas-line");

    expect(layer?.minzoom ?? 0).toBeLessThanOrEqual(WHOLE_DISTRICT_ON_A_PHONE);
  });
});
