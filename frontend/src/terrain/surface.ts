import type { HeightGrid } from "./heights";

/** The arrays of a surface, ready for three.js. Plain data, so a worker can make and send it. */
export interface TerrainSurface {
  position: Float32Array<ArrayBuffer>;
  uv: Float32Array<ArrayBuffer>;
  height: Float32Array<ArrayBuffer>;
  slope: Float32Array<ArrayBuffer>;
  index: Uint32Array<ArrayBuffer>;
}

/**
 * A surface over a grid of heights, centred on the origin: x to the east, z to the south.
 * It lies flat, as the shader lifts it. Each point carries its height above `base` and its
 * slope to the east and to the south, so the light follows whatever the shader multiplies
 * the heights by.
 *
 * @param width of the grid on the ground, in the unit of the heights
 * @param depth the same from north to south
 */
export function terrainSurface(
  { columns, rows, heights }: HeightGrid,
  width: number,
  depth: number,
  base: number,
): TerrainSurface {
  const points = columns * rows;
  const position = new Float32Array(points * 3);
  const uv = new Float32Array(points * 2);
  const height = new Float32Array(points);
  const slope = new Float32Array(points * 2);
  const stepX = width / (columns - 1);
  const stepZ = depth / (rows - 1);
  const at = (column: number, row: number) => heights[row * columns + column] ?? 0;

  for (let row = 0; row < rows; row++) {
    const above = Math.max(row - 1, 0);
    const below = Math.min(row + 1, rows - 1);
    for (let column = 0; column < columns; column++) {
      const left = Math.max(column - 1, 0);
      const right = Math.min(column + 1, columns - 1);
      const point = row * columns + column;
      position[point * 3] = column * stepX - width / 2;
      position[point * 3 + 2] = row * stepZ - depth / 2;
      uv[point * 2] = column / (columns - 1);
      uv[point * 2 + 1] = row / (rows - 1);
      height[point] = at(column, row) - base;
      slope[point * 2] = (at(right, row) - at(left, row)) / ((right - left) * stepX);
      slope[point * 2 + 1] = (at(column, below) - at(column, above)) / ((below - above) * stepZ);
    }
  }

  const index = new Uint32Array((columns - 1) * (rows - 1) * 6);
  let next = 0;
  for (let row = 0; row < rows - 1; row++) {
    for (let column = 0; column < columns - 1; column++) {
      const corner = row * columns + column;
      const under = corner + columns;
      index.set([corner, under, corner + 1, corner + 1, under, under + 1], next);
      next += 6;
    }
  }

  return { position, uv, height, slope, index };
}
