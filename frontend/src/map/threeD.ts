import type {
  ExpressionSpecification,
  LayerSpecification,
  SourceSpecification,
  TerrainSpecification,
} from "maplibre-gl";
import { boundaryLabels } from "./layers/boundaryLabels";
import { colorByLandType, PARCEL_HEIGHTS_LAYER } from "./layers/parcels";
import { HEIGHTS_FROM_ZOOM, type ParcelHeights, TERRAIN_EXAGGERATION } from "./threeDChoice";

/**
 * The 3D view of the map. Nothing of it is in the map's style: the terrain and the raised
 * parcels are added when the visitor turns 3D on and removed when they turn it off, so the 2D
 * map never pays for them. The page loads this module only then.
 */

/** The part of maplibregl.Map the 3D view uses. */
export interface ThreeDMap {
  getSource(id: string): unknown;
  addSource(id: string, source: SourceSpecification): unknown;
  removeSource(id: string): unknown;
  getLayer(id: string): unknown;
  addLayer(layer: LayerSpecification, beforeId?: string): unknown;
  removeLayer(id: string): unknown;
  setTerrain(terrain: TerrainSpecification | null): unknown;
  easeTo(options: { pitch: number; bearing?: number }): unknown;
}

const TERRAIN_SOURCE = "terrain";
const PITCH = 60;

export function enterThreeD(map: ThreeDMap): void {
  if (map.getSource(TERRAIN_SOURCE) === undefined) {
    map.addSource(TERRAIN_SOURCE, {
      type: "raster-dem",
      url: "pmtiles:///data/terrain.pmtiles",
      encoding: "terrarium",
      tileSize: 512,
      attribution: '<a href="https://mapterhorn.com/attribution">© Mapterhorn</a>',
    });
  }
  map.setTerrain({ source: TERRAIN_SOURCE, exaggeration: TERRAIN_EXAGGERATION });
  map.easeTo({ pitch: PITCH });
}

export function leaveThreeD(map: ThreeDMap): void {
  removeHeights(map);
  map.setTerrain(null);
  if (map.getSource(TERRAIN_SOURCE) !== undefined) map.removeSource(TERRAIN_SOURCE);
  map.easeTo({ pitch: 0, bearing: 0 });
}

function removeHeights(map: ThreeDMap): void {
  if (map.getLayer(PARCEL_HEIGHTS_LAYER) !== undefined) map.removeLayer(PARCEL_HEIGHTS_LAYER);
}

/**
 * The height of a parcel in metres. It grows with the square root of the value, because
 * výměry in the okres reach from 1 m² to over a square kilometre.
 */
const HEIGHT: Record<Exclude<ParcelHeights, "none">, ExpressionSpecification> = {
  // 100 m² is 4 m high, 1 ha 40 m and 100 ha 400 m.
  area: ["*", 0.4, ["sqrt", ["get", "area"]]],
  // 10 000 Kč is 10 m high, 1 000 000 Kč 100 m. Without a price the parcel stays flat.
  price: [
    "*",
    0.1,
    ["sqrt", ["max", 0, ["to-number", ["coalesce", ["feature-state", "price"], 0]]]],
  ],
};

/**
 * Raises the parcels by their výměra, or for the admin by their základní cena podle BPEJ.
 *
 * @param match which parcels the filters let through, the others stay flat. Null for all.
 */
export function showHeights(
  map: ThreeDMap,
  heights: ParcelHeights,
  match: ExpressionSpecification | null,
): void {
  removeHeights(map);
  if (heights === "none") return;
  map.addLayer(
    {
      id: PARCEL_HEIGHTS_LAYER,
      type: "fill-extrusion",
      source: "parcels",
      "source-layer": "parcels",
      minzoom: HEIGHTS_FROM_ZOOM,
      filter: ["==", ["geometry-type"], "Polygon"],
      paint: {
        "fill-extrusion-color": colorByLandType,
        "fill-extrusion-height":
          match === null ? HEIGHT[heights] : ["case", match, HEIGHT[heights], 0],
        "fill-extrusion-opacity": 0.9,
      },
    },
    boundaryLabels.layers[0]?.id,
  );
}
