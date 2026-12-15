import type { MapLayerModule } from "./types";

/** Plain paper coloured background under every other layer. */
export const background: MapLayerModule = {
  id: "background",
  sources: {},
  layers: [
    {
      id: "background",
      type: "background",
      paint: { "background-color": "#f5f3ee" },
    },
  ],
};
