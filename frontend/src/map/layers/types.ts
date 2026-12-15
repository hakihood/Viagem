import type { LayerSpecification, SourceSpecification } from "maplibre-gl";

/**
 * One map layer's style: its sources and MapLibre layers. Every map layer lives in
 * its own module in this folder and is listed once in ./index.ts.
 */
export interface MapLayerModule {
  id: string;
  sources: Record<string, SourceSpecification>;
  layers: LayerSpecification[];
}
