import { describe, expect, it } from "vitest";
import { progressOf, STORY, storyAt } from "./story";

describe("the story of the landing page", () => {
  it("starts at the first step and ends at the last", () => {
    expect(storyAt(0)).toEqual(STORY[0]);
    expect(storyAt(STORY.length - 1)).toEqual(STORY.at(-1));
    expect(storyAt(-3)).toEqual(STORY[0]);
    expect(storyAt(99)).toEqual(STORY.at(-1));
  });

  it("moves the camera between two steps", () => {
    const between = storyAt(0.5).tilt;
    const ends = [STORY[0].tilt, STORY[1].tilt].toSorted((a, b) => a - b);
    expect(between).toBeGreaterThan(ends[0] ?? Number.NaN);
    expect(between).toBeLessThan(ends[1] ?? Number.NaN);
  });

  it("highlights farmland in its step only", () => {
    expect(STORY.map(({ farmland }) => farmland)).toEqual([0, 0, 1, 0, 0]);
  });

  it("counts progress in screens scrolled", () => {
    expect(progressOf({ top: 0 }, 800)).toBe(0);
    expect(progressOf({ top: -1200 }, 800)).toBe(1.5);
    expect(progressOf({ top: 300 }, 800)).toBe(0);
  });
});
