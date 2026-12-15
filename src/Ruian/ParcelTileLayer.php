<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Viagem\Tiles\TileLayer;

/**
 * The public tile layer of parcels. The feature id is the RÚIAN id of the parcel.
 */
final class ParcelTileLayer
{
    /**
     * Parcel numbers are only legible this close. Farther tiles leave them out together with
     * the area, which would make the tiles of the whole district several times heavier.
     */
    public const int DETAILS_FROM_ZOOM = 15;

    public static function create(): TileLayer
    {
        return new TileLayer(
            name: 'parcels',
            minZoom: 8,
            // At this zoom one tile unit is about 10 cm on the ground.
            maxZoom: 16,
            extent: 'SELECT ST_Extent(geom_3857) FROM parcel',
            // The wording comes from the licence, see docs/zdroje-dat.md.
            attribution: "SELECT coalesce(
                (SELECT 'ČÚZK, ' || extract(year FROM dataset_date) FROM dataset WHERE name = 'ruian'),
                'ČÚZK'
            )",
            // Every parcel is in every tile it reaches, at every zoom. A parcel too small for
            // the grid of the tile, which ST_AsMVTGeom would drop, stays as a point.
            features: sprintf('SELECT
                    id,
                    coalesce(
                        ST_AsMVTGeom(geom_3857, envelope, extent, buffer),
                        ST_AsMVTGeom(ST_PointOnSurface(geom_3857), envelope, extent, buffer)
                    ) AS geom,
                    land_type,
                    CASE WHEN z >= %1$d THEN area END AS area,
                    CASE WHEN z >= %1$d THEN label END AS number
                FROM parcel JOIN tile ON geom_3857 && buffered
                -- Neighbours in the tile look alike, so brotli packs them better.
                ORDER BY land_type, id', self::DETAILS_FROM_ZOOM),
            // Measured on the densest tiles of okres Jičín: a grid of 256 units keeps them at
            // about a third of the size with 4096. One unit is then 2 to 4 pixels, which a
            // mosaic of filled parcels hides. Outlines show from zoom 14, so does the fine grid.
            extents: [0 => 256, 13 => 512, 14 => 4_096],
        );
    }
}
