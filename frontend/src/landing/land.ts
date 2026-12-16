import type { Bounds } from "../parcels/api";
import { mercatorX, mercatorY, metresPerUnit, readHeights } from "../terrain/heights";
import { type TerrainSurface, terrainSurface } from "../terrain/surface";
import { fetchMosaic, type MosaicPixels } from "./mosaic";

/** How much land around the okres the scene shows, as a share of its width. */
const SURROUNDINGS = 0.16;
/** Points of the surface from west to east. */
const COLUMNS = 400;

/** Everything the landing scene draws. */
export interface Land {
  surface: TerrainSurface;
  mosaic: MosaicPixels;
  /** The size of the okres on the ground in kilometres, the unit of the surface. */
  width: number;
  depth: number;
  /** Where the okres lies on the surface: its west and north edge, width and height, 0 to 1. */
  okres: [number, number, number, number];
}

/** Loads the terrain and the mosaic of the okres. Heavy, so it runs in landWorker.ts. */
export async function loadLand(bounds: Bounds): Promise<Land> {
  const [west, south, east, north] = bounds;
  const margin = (east - west) * SURROUNDINGS;
  const around: Bounds = [west - margin, south - margin, east + margin, north + margin];
  const left = mercatorX(around[0]);
  const top = mercatorY(around[3]);
  const aroundWidth = mercatorX(around[2]) - left;
  const aroundDepth = mercatorY(around[1]) - top;
  const okresWidth = mercatorX(east) - mercatorX(west);
  const okresDepth = mercatorY(south) - mercatorY(north);
  const kilometres = metresPerUnit((south + north) / 2) / 1000;

  const [grid, mosaic] = await Promise.all([
    readHeights(around, COLUMNS, Math.round((COLUMNS * aroundDepth) / aroundWidth)),
    fetchMosaic(),
  ]);
  const heights = grid.heights.map((height) => height / 1000);
  const lowest = heights.reduce((least, height) => Math.min(least, height), Infinity);
  return {
    surface: terrainSurface(
      { ...grid, heights },
      aroundWidth * kilometres,
      aroundDepth * kilometres,
      lowest,
    ),
    mosaic,
    width: okresWidth * kilometres,
    depth: okresDepth * kilometres,
    okres: [
      (mercatorX(west) - left) / aroundWidth,
      (mercatorY(north) - top) / aroundDepth,
      okresWidth / aroundWidth,
      okresDepth / aroundDepth,
    ],
  };
}
