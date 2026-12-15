import type { MapLayerModule } from "./types";

/**
 * The credit ČÚZK asks for is "ČÚZK, [rok]" with the year of the data. Its tile services
 * state no year, so the current one stands in, see docs/zdroje-dat.md.
 */
const cuzkAttribution = `ČÚZK, ${new Date().getFullYear()}`;

/** Tiles in web mercator from the ArcGIS server of ČÚZK, which orders them z, y, x. */
function cuzkTiles(service: string): string {
  return `https://ags.cuzk.gov.cz/arcgis1/rest/services/${service}/MapServer/tile/{z}/{y}/{x}`;
}

/** Základní topografická mapa ČR from ČÚZK. */
export const cuzkBasemap: MapLayerModule = {
  id: "cuzk-basemap",
  sources: {
    "cuzk-basemap": {
      type: "raster",
      tiles: [cuzkTiles("ZTM_WM")],
      tileSize: 256,
      attribution: cuzkAttribution,
    },
  },
  layers: [{ id: "cuzk-basemap", type: "raster", source: "cuzk-basemap" }],
  info: {
    group: "basemap",
    label: "Základní mapa ČÚZK",
    dataSources: ["cuzkBasemap"],
    visibleByDefault: false,
  },
};

/** Ortofoto ČR from ČÚZK. */
export const orthophoto: MapLayerModule = {
  id: "cuzk-orthophoto",
  sources: {
    "cuzk-orthophoto": {
      type: "raster",
      tiles: [cuzkTiles("ORTOFOTO_WM")],
      tileSize: 256,
      attribution: cuzkAttribution,
    },
  },
  layers: [{ id: "cuzk-orthophoto", type: "raster", source: "cuzk-orthophoto" }],
  info: {
    group: "basemap",
    label: "Ortofoto ČÚZK",
    dataSources: ["orthophoto"],
    visibleByDefault: false,
  },
};

/**
 * The katastrální mapa from the WMS of ČÚZK. The service draws it only from about
 * 1 : 5 000, which with tiles of 256 pixels is zoom 17.
 */
export const cadastralMap: MapLayerModule = {
  id: "cuzk-cadastral-map",
  sources: {
    "cuzk-cadastral-map": {
      type: "raster",
      tiles: [
        "https://services.cuzk.gov.cz/wms/local-km-wms.asp?SERVICE=WMS&VERSION=1.3.0&REQUEST=GetMap" +
          "&LAYERS=KN&STYLES=&FORMAT=image/png&TRANSPARENT=true&CRS=EPSG:3857&WIDTH=256&HEIGHT=256" +
          "&BBOX={bbox-epsg-3857}",
      ],
      tileSize: 256,
      minzoom: 17,
      attribution: cuzkAttribution,
    },
  },
  layers: [{ id: "cuzk-cadastral-map", type: "raster", source: "cuzk-cadastral-map", minzoom: 17 }],
  info: {
    group: "overlay",
    label: "Katastrální mapa ČÚZK",
    dataSources: ["cadastralMap"],
    visibleByDefault: false,
    hint: "Jen při velkém přiblížení",
  },
};
