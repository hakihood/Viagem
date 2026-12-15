<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use PDO;
use Viagem\Valuation\ParcelValuation;

/**
 * Blocks of contiguous farmland: parcels of druh pozemku 2 to 7 whose boundaries touch.
 * Parcels count as touching up to 10 cm apart, which bridges the short lines that replace
 * arcs. A path or a stream between two fields is a parcel of its own, so it splits them.
 *
 * @phpstan-type Block array{area: int, parcels: list<int>}
 */
final readonly class FarmlandBlocks
{
    private const float TOUCHING = 0.1;

    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @param int $minArea the least registered area of a block in m²
     * @return list<Block> the largest block first
     */
    public function above(int $minArea): array
    {
        $statement = $this->pdo->prepare(sprintf('
            WITH clustered AS (
                SELECT id, area, ST_ClusterDBSCAN(geom, eps := %F, minpoints := 1) OVER () AS block
                FROM parcel
                WHERE land_type IN (%s)
            ), block AS (
                SELECT sum(area) AS area, json_agg(id ORDER BY id) AS parcels
                FROM clustered
                GROUP BY block
                HAVING sum(area) >= :min_area
            )
            SELECT coalesce(json_agg(json_build_object(\'area\', area, \'parcels\', parcels) ORDER BY area DESC), \'[]\')
            FROM block
        ', self::TOUCHING, ParcelValuation::PRICED_LAND_TYPES));
        $statement->execute(['min_area' => $minArea]);

        /** @var list<Block> */
        return json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);
    }
}
