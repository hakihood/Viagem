/** How many times the scene stretches the heights, so the hills of the okres show from afar. */
export const HEIGHT_EXAGGERATION = 6;

/** One view of the scene. Angles are in degrees. */
export interface StoryStep {
  /** Where the camera stands around the okres, 0 is south of it, 90 east. */
  heading: number;
  /** How high the camera stands, 90 is right above. */
  tilt: number;
  /** The distance of the camera, 1 shows the whole okres. */
  distance: number;
  /** What the camera looks at, from the centre of the okres (0) to its edges (-1 and 1). */
  east: number;
  north: number;
  /** How much farmland stands out from the other parcels, 0 to 1. */
  farmland: number;
}

/** One step per section of the landing page, in their order. */
export const STORY: readonly [StoryStep, StoryStep, ...StoryStep[]] = [
  { heading: -18, tilt: 34, distance: 1, east: 0, north: 0, farmland: 0 },
  { heading: 0, tilt: 72, distance: 1, east: 0, north: 0, farmland: 0 },
  { heading: 28, tilt: 42, distance: 0.95, east: 0, north: -0.1, farmland: 1 },
  { heading: 62, tilt: 20, distance: 0.55, east: -0.1, north: 0.35, farmland: 0 },
  { heading: 0, tilt: 50, distance: 1.05, east: 0, north: 0, farmland: 0 },
];

/** How many screens of the story are scrolled past, from the place of the story on the screen. */
export function progressOf({ top }: { top: number }, screenHeight: number): number {
  return Math.max(0, -top / screenHeight);
}

/** The view after this many screens, easing from one step to the next. */
export function storyAt(progress: number): StoryStep {
  const clamped = Math.min(Math.max(progress, 0), STORY.length - 1);
  const index = Math.min(Math.floor(clamped), STORY.length - 2);
  const from = STORY[index] ?? STORY[0];
  const to = STORY[index + 1] ?? from;
  const linear = clamped - index;
  const eased = linear * linear * (3 - 2 * linear);
  const mix = (key: keyof StoryStep) => from[key] * (1 - eased) + to[key] * eased;
  return {
    heading: mix("heading"),
    tilt: mix("tilt"),
    distance: mix("distance"),
    east: mix("east"),
    north: mix("north"),
    farmland: mix("farmland"),
  };
}
