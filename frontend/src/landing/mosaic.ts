import { LAND_TYPES, UNKNOWN_LAND_TYPE_COLOR } from "../map/landTypes";
import type { Bounds } from "../parcels/api";

/** What the server counted while drawing the mosaic, /data/mosaic.json. See ParcelMosaic there. */
export interface MosaicFacts {
  /** The imported territory, which the mosaic covers edge to edge. */
  bounds: Bounds;
  parcels: number;
  municipalities: number;
  cadastralAreas: number;
  /** Sums of výměra in m². Farmland are the druhy pozemku 2 to 7. */
  area: number;
  farmlandArea: number;
}

function isMosaicFacts(value: unknown): value is MosaicFacts {
  return (
    typeof value === "object" && value !== null && "bounds" in value && Array.isArray(value.bounds)
  );
}

export async function fetchMosaicFacts(signal: AbortSignal): Promise<MosaicFacts> {
  const response = await fetch("/data/mosaic.json", { signal });
  if (!response.ok) throw new Error(`The mosaic answered ${response.status}`);
  const body: unknown = await response.json();
  if (!isMosaicFacts(body)) throw new Error("The mosaic has an unknown shape");
  return body;
}

export interface MosaicPixels {
  width: number;
  height: number;
  /** RGBA: the colour of the druh pozemku, and in alpha whether it is farmland. */
  data: Uint8Array<ArrayBuffer>;
}

/** The colour of land without a parcel, outside the okres. */
export const PAPER = 0xe9e5db;

/** Druhy pozemku 2 to 7 are farmland, the same as in the blocks of farmland (GLOSSARY.md). */
export function isFarmland(landType: number): boolean {
  return landType >= 2 && landType <= 7;
}

/** The RGBA of every code in the mosaic, written as the four bytes of one number. */
function palette(): Uint32Array {
  const colours = new Uint32Array(256).fill(Number.parseInt(UNKNOWN_LAND_TYPE_COLOR.slice(1), 16));
  colours[0] = PAPER;
  for (const { code, color } of LAND_TYPES) colours[code] = Number.parseInt(color.slice(1), 16);
  const bytes = new Uint8Array(colours.length * 4);
  for (const [code, colour] of colours.entries()) {
    bytes.set(
      [colour >> 16, (colour >> 8) & 0xff, colour & 0xff, isFarmland(code) ? 255 : 0],
      code * 4,
    );
  }
  return new Uint32Array(bytes.buffer);
}

/** Loads the mosaic, whose pixels are codes of druh pozemku, and colours it like the map. */
export async function fetchMosaic(): Promise<MosaicPixels> {
  const response = await fetch("/data/mosaic.png");
  if (!response.ok) throw new Error(`The mosaic answered ${response.status}`);
  const bitmap = await createImageBitmap(await response.blob(), {
    colorSpaceConversion: "none",
    premultiplyAlpha: "none",
  });
  const { width, height } = bitmap;
  const context = new OffscreenCanvas(width, height).getContext("2d", { willReadFrequently: true });
  if (context === null) throw new Error("The browser has no 2D canvas");
  context.drawImage(bitmap, 0, 0);
  bitmap.close();
  const codes = context.getImageData(0, 0, width, height).data;
  const colours = palette();
  const pixels = new Uint32Array(width * height);
  for (let pixel = 0; pixel < pixels.length; pixel++) {
    pixels[pixel] = colours[codes[pixel * 4] ?? 0] ?? 0;
  }
  return { width, height, data: new Uint8Array(pixels.buffer) };
}
