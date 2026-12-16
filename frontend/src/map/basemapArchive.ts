import { PMTiles } from "pmtiles";

/**
 * The basemap file, one instance shared by MapLibre's protocol and by the view, which keeps
 * inside the area the file covers. Its key is the path the style asks for.
 */
export const basemapArchive = new PMTiles("/data/basemap.pmtiles");

/** West, south, east, north of the land the basemap file draws, null when unreadable. */
export async function basemapBounds(): Promise<readonly number[] | null> {
  try {
    const header = await basemapArchive.getHeader();
    return [header.minLon, header.minLat, header.maxLon, header.maxLat];
  } catch {
    return null;
  }
}
