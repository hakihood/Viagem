<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Viagem\Tiles\TileLayer;

/**
 * The public tile layers of obce and katastrální území. Each area is a polygon with its
 * extent in degrees (west, south, east, north), so that a tap can zoom to the whole of it,
 * and one point with its name at the definition point RÚIAN gives it. Both have the RÚIAN
 * code as their feature id.
 */
final class BoundaryTileLayer
{
    public static function municipalities(): TileLayer
    {
        return self::create('municipalities', 'municipality');
    }

    public static function cadastralAreas(): TileLayer
    {
        return self::create('cadastral_areas', 'cadastral_area');
    }

    private static function create(string $name, string $table): TileLayer
    {
        return new TileLayer(
            name: $name,
            minZoom: 8,
            // Boundaries are long lines, so closer tiles would add nothing but more of them.
            maxZoom: 14,
            extent: sprintf('SELECT ST_Extent(geom_3857) FROM %s', $table),
            // The wording comes from the licence, see docs/zdroje-dat.md.
            attribution: "SELECT coalesce(
                (SELECT 'ČÚZK, ' || extract(year FROM dataset_date) FROM dataset WHERE name = 'ruian'),
                'ČÚZK'
            )",
            features: sprintf('SELECT
                    code AS id,
                    ST_AsMVTGeom(geom_3857, envelope, extent, buffer) AS geom,
                    NULL AS name,
                    ST_XMin(degrees) AS west,
                    ST_YMin(degrees) AS south,
                    ST_XMax(degrees) AS east,
                    ST_YMax(degrees) AS north
                FROM %1$s
                    JOIN tile ON geom_3857 && buffered,
                    ST_Transform(ST_Envelope(geom_3857), 4326) AS degrees
                UNION ALL
                SELECT code, ST_AsMVTGeom(label_point, envelope, extent, buffer), name, NULL, NULL, NULL, NULL
                FROM %1$s
                    CROSS JOIN ST_Transform(definition_point, 3857) AS label_point
                    JOIN tile ON ST_Intersects(label_point, envelope)', $table),
        );
    }
}
