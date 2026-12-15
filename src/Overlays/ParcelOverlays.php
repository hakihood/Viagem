<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use PDO;

/**
 * What the overlays say about one parcel. Everything here is public.
 *
 * @phpstan-type Overlays array{
 *     lpis: list<array{block: string, culture: string, area: int}>,
 *     floodZones: list<array{stream: string, area: int}>,
 * }
 */
final readonly class ParcelOverlays
{
    /**
     * An overlap counts from 10 m² and from 1 % of the registered area of the parcel. Smaller
     * ones come from boundaries drawn differently in each source. The SQL condition on the
     * columns area (the overlap in m², before rounding) and parcel_area.
     */
    public const string COUNTS = 'area >= 10 AND area >= 0.01 * parcel_area';

    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @param int $id the RÚIAN id of the parcel
     * @return Overlays
     */
    public function find(int $id): array
    {
        $statement = $this->pdo->prepare(sprintf("
            SELECT json_build_object(
                'lpis', coalesce((
                    SELECT json_agg(json_build_object(
                        'block', b.square || ' ' || b.code,
                        'culture', b.culture_name,
                        'area', l.area
                    ) ORDER BY l.area DESC, b.id)
                    FROM parcel_lpis_block l JOIN lpis_block b ON b.id = l.block_id
                    WHERE l.parcel_id = :id
                ), '[]'),
                'floodZones', coalesce((
                    SELECT json_agg(json_build_object('stream', stream, 'area', round(area)::integer) ORDER BY area DESC, stream)
                    FROM (
                        SELECT f.stream, sum(ST_Area(ST_Intersection(f.geom, p.geom))) AS area,
                            min(p.area) AS parcel_area
                        FROM parcel p JOIN flood_zone f ON f.geom && p.geom AND ST_Intersects(f.geom, p.geom)
                        WHERE p.id = :id
                        GROUP BY f.stream
                    ) AS overlap
                    WHERE %s
                ), '[]')
            )
        ", self::COUNTS));
        $statement->execute(['id' => $id]);

        /** @var Overlays */
        return json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);
    }
}
