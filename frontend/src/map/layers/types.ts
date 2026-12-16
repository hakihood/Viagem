import type { LayerSpecification, Map as MapLibreMap, SourceSpecification } from "maplibre-gl";
import type { ClickedFeature, Tap } from "../clickDispatcher";
import type { LayerInfo } from "../layerChoice";
import type { ParcelChooser } from "../mapMode";

/**
 * What a layer's click handler may act on. A choice of a parcel goes to the chooser,
 * which decides by the map's mode what it means.
 */
export interface MapClickContext {
  map: MapLibreMap;
  chooser: ParcelChooser;
}

/**
 * One map layer: its sources, its MapLibre layers and what a click on them does.
 * Every map layer lives in its own module in this folder and is listed once in
 * ./index.ts, so a new clickable layer adds a file and one line, never edits the page.
 */
export interface MapLayerModule {
  id: string;
  sources: Record<string, SourceSpecification>;
  layers: LayerSpecification[];
  /** Layers a feature adds to the map only while it is on. Their clicks go to onClick too. */
  addedLayers?: string[];
  /**
   * Called when one of this module's layers is the topmost clicked layer that
   * reacts to clicks. A click on no reacting layer is a choice of nothing.
   */
  onClick?: (feature: ClickedFeature, context: MapClickContext, tap: Tap) => void;
  /** How the module appears in the layers panel. Without it, the module is always on. */
  info?: LayerInfo;
  /** MapLibre layers shown only over our own basemap, as they would hide any other. */
  ownBasemapOnly?: string[];
}
