import {
  type HeightGrid,
  heightAt,
  mercatorX,
  mercatorY,
  metresPerUnit,
} from "../../terrain/heights";
import type { Bounds, ParcelShape } from "../api";

/** How much wider than the parcel the preview is, and how wide at least, in metres. */
const AROUND = 1.8;
const LEAST_WIDTH = 120;

/** The square on the ground that the preview of a parcel shows, with the parcel in the middle. */
export function previewBounds({ coordinates }: ParcelShape): Bounds {
  const outline = coordinates[0] ?? [];
  const longitudes = outline.map(([longitude]) => longitude);
  const latitudes = outline.map(([, latitude]) => latitude);
  const west = Math.min(...longitudes);
  const east = Math.max(...longitudes);
  const south = Math.min(...latitudes);
  const north = Math.max(...latitudes);

  const x = (mercatorX(west) + mercatorX(east)) / 2;
  const y = (mercatorY(south) + mercatorY(north)) / 2;
  const half =
    Math.max(
      (mercatorX(east) - mercatorX(west)) * AROUND,
      (mercatorY(south) - mercatorY(north)) * AROUND,
      LEAST_WIDTH / metresPerUnit((south + north) / 2),
    ) / 2;
  return [longitudeOf(x - half), latitudeOf(y + half), longitudeOf(x + half), latitudeOf(y - half)];
}

function longitudeOf(x: number): number {
  return x * 360 - 180;
}
function latitudeOf(y: number): number {
  return (Math.atan(Math.exp((0.5 - y) * 2 * Math.PI)) * 360) / Math.PI - 90;
}

/** Where a place lies within the bounds, from the north west corner (0, 0) to (1, 1). */
export function placeIn(
  [west, south, east, north]: Bounds,
  [longitude, latitude]: readonly [number, number],
): [number, number] {
  return [
    (longitude - west) / (east - west),
    (mercatorY(latitude) - mercatorY(north)) / (mercatorY(south) - mercatorY(north)),
  ];
}

/** Whether a point lies inside the rings, with holes left out, by the even-odd rule. */
function inside(rings: readonly (readonly [number, number])[][], x: number, y: number): boolean {
  let within = false;
  for (const ring of rings) {
    for (const [index, [x1, y1]] of ring.entries()) {
      const [x2, y2] = ring[index + 1] ?? [x1, y1];
      if (y1 > y !== y2 > y && x < x1 + ((y - y1) / (y2 - y1)) * (x2 - x1)) within = !within;
    }
  }
  return within;
}

/** The lowest and the highest place of the parcel in metres above sea level. */
export function heightRange(
  grid: HeightGrid,
  bounds: Bounds,
  { coordinates }: ParcelShape,
): { lowest: number; highest: number } {
  const rings = coordinates.map((ring) => ring.map((point) => placeIn(bounds, point)));
  const heights = rings
    .flat()
    .map(([x, y]) => heightAt(grid, x * (grid.columns - 1), y * (grid.rows - 1)));
  for (let row = 0; row < grid.rows; row++) {
    for (let column = 0; column < grid.columns; column++) {
      if (inside(rings, column / (grid.columns - 1), row / (grid.rows - 1))) {
        heights.push(heightAt(grid, column, row));
      }
    }
  }
  return {
    lowest: heights.reduce((least, height) => Math.min(least, height), Infinity),
    highest: heights.reduce((most, height) => Math.max(most, height), -Infinity),
  };
}

/** The step between contour lines in metres, so a preview has about a dozen at most. */
export function contourInterval(relief: number): number {
  return [1, 2, 5, 10, 20, 50].find((interval) => relief / interval <= 12) ?? 100;
}
