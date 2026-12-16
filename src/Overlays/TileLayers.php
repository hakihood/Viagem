<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use Viagem\Tiles\TileLayer;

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
            // A díl too small for the grid, which ST_AsMVTGeom drops, is drawn as a square of
            // one grid unit in the tile where it lies, so no díl disappears from afar.
            features: "SELECT
                    id,
                    coalesce(
                        ST_AsMVTGeom(geom_3857, envelope, extent, buffer),
                        ST_ForcePolygonCCW(ST_MakeEnvelope(ST_X(point), ST_Y(point), ST_X(point) + 1, ST_Y(point) + 1))
                    ) AS geom,
                    culture,
                    square || ' ' || code AS block
                FROM lpis_block
                    JOIN tile ON geom_3857 && buffered
                    CROSS JOIN LATERAL ST_AsMVTGeom(ST_PointOnSurface(geom_3857), envelope, extent, 0) AS point",
            // Measured on okres Jičín: with 4096 units the tiles of zoom 9 and 10 had 234 and
            // 306 kB. One unit of the coarser grid is at most a pixel.
            extents: [0 => 1_024, 11 => 4_096],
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
            features: 'SELECT
                    id,
                    ST_AsMVTGeom(geom_3857, envelope, extent, buffer) AS geom,
                    stream
                FROM flood_zone JOIN tile ON geom_3857 && buffered',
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
            features: 'SELECT
                    id,
                    ST_AsMVTGeom(geom_3857, envelope, extent, buffer) AS geom,
                    category,
                    name
                FROM protected_area JOIN tile ON geom_3857 && buffered',
        );
    }
}
