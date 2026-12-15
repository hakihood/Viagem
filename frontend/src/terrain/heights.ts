import { PMTiles } from "pmtiles";
import type { Bounds } from "../parcels/api";

/**
 * Heights read straight from our terrain extract (TerrainExtract on the server), for the
 * three.js scenes. MapLibre reads the same file on its own for the 3D map.
 */
export const TERRAIN_URL = "/data/terrain.pmtiles";

/** The width and height of a Mapterhorn tile in pixels. */
const TILE_SIZE = 512;

/** Heights in metres on a grid over a part of the map, rows from the north. */
export interface HeightGrid {
  columns: number;
  rows: number;
  heights: Float32Array;
}

/** Web mercator with the whole world from 0 to 1, y from the north. */
export function mercatorX(longitude: number): number {
  return (longitude + 180) / 360;
}
export function mercatorY(latitude: number): number {
  return 0.5 - Math.log(Math.tan(Math.PI / 4 + (latitude * Math.PI) / 360)) / (2 * Math.PI);
}

const EARTH_CIRCUMFERENCE = 40_075_016.686;

/** How many metres on the ground one unit of mercatorX and mercatorY is at this latitude. */
export function metresPerUnit(latitude: number): number {
  return EARTH_CIRCUMFERENCE * Math.cos((latitude * Math.PI) / 180);
}

/** The heights in the pixels of a tile in the terrarium encoding, in metres. */
export function decodeTerrarium(rgba: Uint8ClampedArray): Float32Array {
  const heights = new Float32Array(rgba.length / 4);
  for (let pixel = 0; pixel < heights.length; pixel++) {
    const red = rgba[pixel * 4] ?? 0;
    const green = rgba[pixel * 4 + 1] ?? 0;
    const blue = rgba[pixel * 4 + 2] ?? 0;
    heights[pixel] = red * 256 + green + blue / 256 - 32_768;
  }
  return heights;
}

/** The height at a place of the grid, columns and rows counted from 0, between its points. */
export function heightAt(
  { columns, rows, heights }: HeightGrid,
  column: number,
  row: number,
): number {
  const x = Math.min(Math.max(column, 0), columns - 1);
  const y = Math.min(Math.max(row, 0), rows - 1);
  const left = Math.min(Math.floor(x), Math.max(columns - 2, 0));
  const top = Math.min(Math.floor(y), Math.max(rows - 2, 0));
  const at = (c: number, r: number) =>
    heights[Math.min(r, rows - 1) * columns + Math.min(c, columns - 1)] ?? 0;
  const upper = at(left, top) + (x - left) * (at(left + 1, top) - at(left, top));
  const lower = at(left, top + 1) + (x - left) * (at(left + 1, top + 1) - at(left, top + 1));
  return upper + (y - top) * (lower - upper);
}

interface TileRange {
  z: number;
  left: number;
  right: number;
  top: number;
  bottom: number;
}

/**
 * The tiles that cover the bounds with at least this many pixels from west to east, or at
 * the closest zoom there is.
 */
export function tilesFor(
  [west, south, east, north]: Bounds,
  columns: number,
  maxZoom: number,
): TileRange {
  const width = mercatorX(east) - mercatorX(west);
  const wanted = Math.ceil(Math.log2(columns / (width * TILE_SIZE)));
  const z = Math.min(Math.max(wanted, 0), maxZoom);
  const tile = (value: number) => Math.floor(value * 2 ** z);
  return {
    z,
    left: tile(mercatorX(west)),
    right: tile(mercatorX(east)),
    top: tile(mercatorY(north)),
    bottom: tile(mercatorY(south)),
  };
}

async function decodeTile(data: ArrayBuffer): Promise<Float32Array> {
  // The pixels are numbers, so the browser must not touch them as colours.
  const bitmap = await createImageBitmap(new Blob([data]), {
    colorSpaceConversion: "none",
    premultiplyAlpha: "none",
  });
  const context = new OffscreenCanvas(bitmap.width, bitmap.height).getContext("2d", {
    willReadFrequently: true,
  });
  if (context === null) throw new Error("The browser has no 2D canvas");
  context.drawImage(bitmap, 0, 0);
  bitmap.close();
  return decodeTerrarium(context.getImageData(0, 0, TILE_SIZE, TILE_SIZE).data);
}

/**
 * Reads the heights over the bounds, evenly spaced in web mercator with the first and last
 * column and row on the edges. A place the extract does not cover gets the lowest height found.
 */
export async function readHeights(
  bounds: Bounds,
  columns: number,
  rows: number,
  signal?: AbortSignal,
): Promise<HeightGrid> {
  const archive = new PMTiles(TERRAIN_URL);
  const { maxZoom } = await archive.getHeader();
  const { z, left, right, top, bottom } = tilesFor(bounds, columns, maxZoom);

  // All needed tiles side by side in one grid of pixels.
  const across = right - left + 1;
  const down = bottom - top + 1;
  const pixels: HeightGrid = {
    columns: across * TILE_SIZE,
    rows: down * TILE_SIZE,
    heights: new Float32Array(across * down * TILE_SIZE ** 2).fill(Number.NaN),
  };
  let lowest = Number.POSITIVE_INFINITY;
  const indexes = Array.from({ length: across * down }, (_, index) => index);
  await Promise.all(
    indexes.map(async (index) => {
      const column = index % across;
      const row = Math.floor(index / across);
      const tile = await archive.getZxy(z, left + column, top + row, signal);
      if (tile === undefined) return;
      const heights = await decodeTile(tile.data);
      for (const height of heights) lowest = Math.min(lowest, height);
      for (let line = 0; line < TILE_SIZE; line++) {
        pixels.heights.set(
          heights.subarray(line * TILE_SIZE, (line + 1) * TILE_SIZE),
          (row * TILE_SIZE + line) * pixels.columns + column * TILE_SIZE,
        );
      }
    }),
  );
  if (!Number.isFinite(lowest)) throw new Error("The terrain extract does not cover this place");

  const [west, south, east, north] = bounds;
  const scale = 2 ** z * TILE_SIZE;
  const x0 = mercatorX(west) * scale - left * TILE_SIZE;
  const x1 = mercatorX(east) * scale - left * TILE_SIZE;
  const y0 = mercatorY(north) * scale - top * TILE_SIZE;
  const y1 = mercatorY(south) * scale - top * TILE_SIZE;
  const heights = new Float32Array(columns * rows);
  for (let row = 0; row < rows; row++) {
    for (let column = 0; column < columns; column++) {
      // A pixel holds the height of its centre.
      const height = heightAt(
        pixels,
        x0 + ((x1 - x0) * column) / (columns - 1) - 0.5,
        y0 + ((y1 - y0) * row) / (rows - 1) - 0.5,
      );
      heights[row * columns + column] = Number.isNaN(height) ? lowest : height;
    }
  }
  return { columns, rows, heights };
}
