import { describe, expect, it } from "vitest";
import { createPendingPick } from "./pendingPick";

describe("createPendingPick", () => {
  it("applies a pick at once when the map is ready", () => {
    const applied: string[] = [];
    const picks = createPendingPick<string, string>((map, pick) => applied.push(`${map}:${pick}`));

    picks.pick("map", "Jičín");

    expect(applied).toEqual(["map:Jičín"]);
  });

  it("holds a pick made before the map loads and applies it once when the map is ready", () => {
    const applied: string[] = [];
    const picks = createPendingPick<string, string>((map, pick) => applied.push(`${map}:${pick}`));

    picks.pick(null, "Jičín");
    expect(applied).toEqual([]);

    picks.mapReady("map");
    picks.mapReady("map");

    expect(applied).toEqual(["map:Jičín"]);
  });

  it("applies only the latest of several early picks", () => {
    const applied: string[] = [];
    const picks = createPendingPick<string, string>((map, pick) => applied.push(`${map}:${pick}`));

    picks.pick(null, "Jičín");
    picks.pick(null, "Nová Paka");
    picks.mapReady("map");

    expect(applied).toEqual(["map:Nová Paka"]);
  });
});
