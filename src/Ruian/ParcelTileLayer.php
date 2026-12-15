<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Viagem\Tiles\TileLayer;
use Viagem\Tiles\TileStore;

/**
 * The public tile layer of parcels. The feature id is the RÚIAN id of the parcel.
 */
final class ParcelTileLayer
{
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
            features: sprintf(
                'SELECT
                    id,
                    ST_AsMVTGeom(geom_3857, envelope, %d, %d) AS geom,
                    land_type,
                    area,
                    label AS number
                FROM parcel JOIN tile ON geom_3857 && buffered',
                TileStore::EXTENT,
                TileStore::BUFFER,
            ),
        );
    }
}
