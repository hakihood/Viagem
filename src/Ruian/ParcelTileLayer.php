<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Viagem\Tiles\TileLayer;

/**
 * The public tile layer of parcels. The feature id is the RÚIAN id of the parcel, on every
 * feature a style draws.
 */
final class ParcelTileLayer
{
    /**
     * Parcel numbers are only legible this close, so farther tiles leave them out. The area
     * stays in every drawn feature, because the map filters parcels by it at every zoom.
     */
    public const int NUMBERS_FROM_ZOOM = 15;

    /** Points of parcels too small for the grid snap to every this many tile units. */
    private const int POINT_GRID = 16;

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
            // Every parcel is in every tile at every zoom. A parcel too small for the grid
            // of a far tile, which ST_AsMVTGeom would drop, stays as a point in the tile where
            // it lies. No style draws such a point, so it is bare: no id, as nothing can click
            // or highlight it, and only its druh pozemku. Points sit on a coarse grid and come
            // sorted by druh pozemku and position, so most of them repeat the one before and
            // brotli packs them to almost nothing (ADR 0009).
            //
            // Far tiles round the area down to one significant digit. The filter chips compare
            // it with bounds of one significant digit, so they still match exactly, and
            // the rounded numbers pack much better. Close tiles carry the exact area and add one
            // point per parcel at its RÚIAN definition point, which carries the number once
            // even when tile edges cut the parcel.
            features: sprintf('WITH clipped AS (
                    SELECT
                        z,
                        parcel.id,
                        land_type,
                        CASE WHEN z >= %1$d THEN area ELSE area / unit * unit END AS area,
                        CASE WHEN z >= %1$d THEN label END AS number,
                        ST_AsMVTGeom(geom_3857, envelope, extent, buffer) AS shape,
                        CASE WHEN z < %1$d THEN ST_AsMVTGeom(ST_PointOnSurface(geom_3857), envelope, extent, 0) END AS point
                    FROM tile
                        JOIN parcel ON geom_3857 && buffered
                        CROSS JOIN LATERAL (SELECT (10 ^ floor(log(greatest(area, 1))))::integer AS unit) AS rounding
                )
                SELECT id, geom, land_type, area, number
                FROM (
                    SELECT 0 AS kind, id, shape AS geom, land_type, area, number FROM clipped WHERE shape IS NOT NULL
                    UNION ALL
                    SELECT 1, NULL, ST_SnapToGrid(point, %2$d), land_type, NULL, NULL
                    FROM clipped
                    WHERE shape IS NULL AND point IS NOT NULL
                    UNION ALL
                    SELECT 0, parcel.id, ST_AsMVTGeom(label_point, envelope, extent, buffer), land_type, area, label
                    FROM tile
                        JOIN parcel ON geom_3857 && envelope
                        CROSS JOIN ST_Transform(definition_point, 3857) AS label_point
                    WHERE z >= %1$d AND ST_Intersects(label_point, envelope)
                ) AS features
                ORDER BY
                    kind,
                    land_type,
                    CASE WHEN kind = 1 THEN ST_Y(geom) END,
                    CASE WHEN kind = 1 THEN ST_X(geom) END,
                    id', self::NUMBERS_FROM_ZOOM, self::POINT_GRID),
            // Measured on the densest tiles of okres Jičín: a grid of 256 units keeps them at
            // about half the size with 4096. One unit is then 2 to 4 pixels, which a
            // mosaic of filled parcels hides. Outlines show from zoom 14, so does the fine grid.
            extents: [0 => 256, 13 => 512, 14 => 4_096],
        );
    }
}
