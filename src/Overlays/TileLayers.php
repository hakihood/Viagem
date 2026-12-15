<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use Viagem\Tiles\TileLayer;
use Viagem\Tiles\TileStore;

/**
 * The public tile layers of the overlays. Every column besides id and geom is public, so
 * the uživatel půdy of LPIS is never selected here.
 */
final class TileLayers
{
    public static function lpis(): TileLayer
    {
        return new TileLayer(
            name: 'lpis',
            minZoom: 8,
            maxZoom: 16,
            extent: 'SELECT ST_Extent(geom_3857) FROM lpis_block',
            // The wording the Ministry recommends, see docs/zdroje-dat.md.
            attribution: "SELECT coalesce(
                (SELECT 'LPIS, Ministerstvo zemědělství ČR, stav k ' || to_char(dataset_date, 'FMDD. FMMM. YYYY')
                    FROM dataset WHERE name = 'lpis'),
                'LPIS, Ministerstvo zemědělství ČR'
            )",
            features: sprintf(
                "SELECT
                    id,
                    ST_AsMVTGeom(geom_3857, envelope, %d, %d) AS geom,
                    culture,
                    square || ' ' || code AS block
                FROM lpis_block JOIN tile ON geom_3857 && buffered",
                TileStore::EXTENT,
                TileStore::BUFFER,
            ),
        );
    }

    public static function floodZones(): TileLayer
    {
        return new TileLayer(
            name: 'flood_zones',
            minZoom: 8,
            maxZoom: 16,
            extent: 'SELECT ST_Extent(geom_3857) FROM flood_zone',
            // The wording of the source, see docs/zdroje-dat.md.
            attribution: "SELECT 'Záplavová území Q100 © VÚV TGM, v. v. i., CC BY 4.0'",
            features: sprintf(
                'SELECT
                    id,
                    ST_AsMVTGeom(geom_3857, envelope, %d, %d) AS geom,
                    stream
                FROM flood_zone JOIN tile ON geom_3857 && buffered',
                TileStore::EXTENT,
                TileStore::BUFFER,
            ),
        );
    }

    public static function protectedAreas(): TileLayer
    {
        return new TileLayer(
            name: 'protected_areas',
            minZoom: 8,
            maxZoom: 16,
            extent: 'SELECT ST_Extent(geom_3857) FROM protected_area',
            // The wording of the source, see docs/zdroje-dat.md.
            attribution: "SELECT '© AOPK ČR'",
            features: sprintf(
                'SELECT
                    id,
                    ST_AsMVTGeom(geom_3857, envelope, %d, %d) AS geom,
                    category,
                    name
                FROM protected_area JOIN tile ON geom_3857 && buffered',
                TileStore::EXTENT,
                TileStore::BUFFER,
            ),
        );
    }
}
