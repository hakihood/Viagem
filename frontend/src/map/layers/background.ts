import { OWN_BASEMAP } from "../layerChoice";
import type { MapLayerModule } from "./types";

/**
 * Plain paper coloured background under every other layer. Together with the parcels
 * coloured by druh pozemku it is our own basemap.
 */
export const background: MapLayerModule = {
  id: OWN_BASEMAP,
  sources: {},
  layers: [
    {
      id: "background",
      type: "background",
      paint: { "background-color": "#f5f3ee" },
    },
  ],
  info: {
    group: "basemap",
    label: "Naše mapa",
    dataSources: ["ruian", "protomaps"],
    visibleByDefault: true,
  },
};
