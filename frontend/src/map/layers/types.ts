import type { LayerSpecification, Map as MapLibreMap, SourceSpecification } from "maplibre-gl";
import type { ReactNode } from "react";
import type { ClickedFeature, Tap } from "../clickDispatcher";
import type { LayerInfo } from "../layerChoice";

/** Opens and closes the bottom sheet of the map screen. */
export interface SheetControls {
  open: (content: ReactNode) => void;
  close: () => void;
}

/** A parcel as a selection needs it, read from its tile. */
export interface ParcelFacts {
  id: number;
  /** Null in far tiles, which leave the number out (ADR 0009). */
  number: string | null;
  area: number;
}

/**
 * The selection mode of a nabídka k prodeji, or of the admin. While it is on, a click on a parcel
 * adds it to the selection or removes it, instead of opening its detail.
 */
export interface OfferSelectionMode {
  isSelecting: () => boolean;
  toggle: (parcel: ParcelFacts) => void;
}

/**
 * What a layer's click handler may act on. A feature that changes what a click
 * means adds its state here, as the selection mode does.
 */
export interface MapClickContext {
  map: MapLibreMap;
  sheet: SheetControls;
  offer: OfferSelectionMode;
}

/** For maps without a nabídka k prodeji, such as the admin's view of one. */
export const NO_OFFER_SELECTION: OfferSelectionMode = {
  isSelecting: () => false,
  toggle: () => undefined,
};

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
   * reacts to clicks. A click on no reacting layer closes the sheet.
   */
  onClick?: (feature: ClickedFeature, context: MapClickContext, tap: Tap) => void;
  /** How the module appears in the layers panel. Without it, the module is always on. */
  info?: LayerInfo;
  /** MapLibre layers shown only over our own basemap, as they would hide any other. */
  ownBasemapOnly?: string[];
}
