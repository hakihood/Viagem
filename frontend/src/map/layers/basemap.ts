import { layers, namedFlavor } from "@protomaps/basemaps";
import type { MapLayerModule } from "./types";

/**
 * The Protomaps basemap, cut to the okres and served by us as one PMTiles file (see
 * BasemapModule on the server). It shows the land around the okres and the roads and water
 * under the parcels. Its labels are left out: they would need fonts for every script and
 * icons, and our own names of obce and katastrální území are what matters here.
 */
export const basemap: MapLayerModule = {
  id: "basemap",
  sources: {
    basemap: {
      type: "vector",
      url: "pmtiles:///data/basemap.pmtiles",
      attribution:
        '<a href="https://www.openstreetmap.org/copyright">© přispěvatelé OpenStreetMap</a>',
    },
  },
  layers: layers("basemap", namedFlavor("light"), { lang: "cs" }).filter(
    (layer) => layer.type !== "symbol" && layer.type !== "background",
  ),
};
