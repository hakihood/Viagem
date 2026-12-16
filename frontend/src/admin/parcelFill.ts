import type { FillLayerSpecification, Map as MapLibreMap } from "maplibre-gl";

/**
 * Adds a fill over all parcels while an admin mode is on. With the same source, filter and
 * layout as the parcels-fill layer, MapLibre gives both one bucket, so the shapes are cut into
 * triangles and stored on the GPU only once. The layer is gone again when the mode ends.
 */
export function addParcelFill(
  map: MapLibreMap,
  id: string,
  paint: NonNullable<FillLayerSpecification["paint"]>,
): void {
  const filter = map.getFilter("parcels-fill");
  map.addLayer(
    {
      id,
      type: "fill",
      source: "parcels",
      "source-layer": "parcels",
      ...(filter === undefined || filter === null ? {} : { filter }),
      layout: { visibility: "visible" },
      paint: { "fill-antialias": false, ...paint },
    },
    "parcels-outline",
  );
}

export function removeLayer(map: MapLibreMap, id: string): void {
  // The map is gone when the page is left with the mode on.
  if (map.getLayer(id) !== undefined) map.removeLayer(id);
}
