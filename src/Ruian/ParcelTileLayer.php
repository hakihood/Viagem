<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Viagem\Tiles\TileLayer;

/**
 * The public tile layer of parcels. The feature id is the RÚIAN id of the parcel.
 */
final class ParcelTileLayer
{
    /** Parcel numbers are only legible this close, so farther tiles leave them out. */
    public const int NUMBERS_FROM_ZOOM = 15;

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
                    area,
                    CASE WHEN z >= %d THEN label END AS number
                FROM parcel JOIN tile ON geom_3857 && buffered', self::NUMBERS_FROM_ZOOM),
        );
    }
}
