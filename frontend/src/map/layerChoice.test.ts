import { describe, expect, it } from "vitest";
import {
  chooseBasemap,
  defaultChoice,
  failedLayer,
  layerVisibility,
  OWN_BASEMAP,
  toggleOverlay,
  type ChoosableModule,
} from "./layerChoice";

// Structural stand-ins with the parts the choice reads: ids, layer ids, sources and the group.
const modules: ChoosableModule[] = [
  {
    id: OWN_BASEMAP,
    sources: {},
    layers: [{ id: "background" }],
    info: { group: "basemap", label: "Naše mapa", dataSources: ["ruian"], visibleByDefault: true },
  },
  {
    id: "photo",
    sources: { photo: {} },
    layers: [{ id: "photo" }],
    info: {
      group: "basemap",
      label: "Ortofoto",
      dataSources: ["orthophoto"],
      visibleByDefault: false,
    },
  },
  {
    id: "parcels",
    sources: { parcels: {} },
    layers: [{ id: "parcels-fill" }, { id: "parcels-outline" }],
    ownBasemapOnly: ["parcels-fill"],
  },
  {
    id: "zones",
    sources: { zones: {} },
    layers: [{ id: "zones-fill" }, { id: "zones-line" }],
    info: { group: "overlay", label: "Záplavy", dataSources: ["q100"], visibleByDefault: false },
  },
];

describe("layer choice", () => {
  it("starts with our own map and the overlays that are on by default", () => {
    expect(defaultChoice(modules)).toEqual({ basemap: OWN_BASEMAP, overlays: [] });
    expect(layerVisibility(modules, defaultChoice(modules))).toEqual({
      background: "visible",
      photo: "none",
      "parcels-fill": "visible",
      "parcels-outline": "visible",
      "zones-fill": "none",
      "zones-line": "none",
    });
  });

  it("shows one basemap at a time and hides the parcel colours over a foreign one", () => {
    const choice = chooseBasemap(defaultChoice(modules), "photo");

    expect(layerVisibility(modules, choice)).toMatchObject({
      background: "none",
      photo: "visible",
      "parcels-fill": "none",
      "parcels-outline": "visible",
    });
  });

  it("turns an overlay on and off with all its layers", () => {
    const on = toggleOverlay(defaultChoice(modules), "zones");
    const off = toggleOverlay(on, "zones");

    expect(layerVisibility(modules, on)).toMatchObject({
      "zones-fill": "visible",
      "zones-line": "visible",
    });
    expect(off.overlays).toEqual([]);
  });

  it("names the layer whose source failed and ignores sources of no choosable layer", () => {
    expect(failedLayer(modules, "photo")?.label).toBe("Ortofoto");
    expect(failedLayer(modules, "parcels")).toBeNull();
    expect(failedLayer(modules, undefined)).toBeNull();
  });
});
