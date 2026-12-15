import type { LayerSpecification, Map as MapLibreMap, SourceSpecification } from "maplibre-gl";
import type { ReactNode } from "react";
import type { ClickedFeature } from "../clickDispatcher";
import type { LayerInfo } from "../layerChoice";

/** Opens and closes the bottom sheet of the map screen. */
export interface SheetControls {
  open: (content: ReactNode) => void;
  close: () => void;
}

/**
 * What a layer's click handler may act on. A later feature that changes what a
 * click means (for example a selection mode) adds its state here.
 */
export interface MapClickContext {
  map: MapLibreMap;
  sheet: SheetControls;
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
  /**
   * Called when one of this module's layers is the topmost clicked layer that
   * reacts to clicks. A click on no reacting layer closes the sheet.
   */
  onClick?: (feature: ClickedFeature, context: MapClickContext) => void;
  /** How the module appears in the layers panel. Without it, the module is always on. */
  info?: LayerInfo;
  /** MapLibre layers shown only over our own basemap, as they would hide any other. */
  ownBasemapOnly?: string[];
}
