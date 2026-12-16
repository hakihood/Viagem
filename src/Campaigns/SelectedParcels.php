<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use PDO;

/**
 * Reads parcels of the imported data by place: the ones inside a lasso, and their boundaries.
 */
final readonly class SelectedParcels
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * The parcels whose definition point, where the map writes their number, lies in the
     * lasso. A long road is so not picked by a lasso that only crosses it.
     *
     * @param int $limit the most ids to return
     * @return list<int>
     */
    public function inside(Lasso $lasso, int $limit): array
    {
        // The index on geom_3857 narrows the search, as every definition point lies in its parcel.
        $statement = $this->pdo->prepare('
            WITH lasso AS MATERIALIZED (
                SELECT ST_Transform(shape, 5514) AS geom, ST_Transform(shape, 3857) AS geom_3857
                FROM ST_CollectionExtract(ST_MakeValid(ST_GeomFromText(:lasso, 4326)), 3) AS shape
            )
            SELECT p.id
            FROM lasso JOIN parcel p ON p.geom_3857 && lasso.geom_3857 AND ST_Within(p.definition_point, lasso.geom)
            LIMIT :limit
        ');
        $statement->execute(['lasso' => $lasso->wellKnownText(), 'limit' => $limit]);

        /** @var list<int> */
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @param list<int> $ids RÚIAN ids
     * @return array<int, string> the boundary of each parcel as a GeoJSON geometry in WGS 84, by id
     */
    public function geometries(array $ids): array
    {
        // Seven decimals are about a centimetre. The outer ring is counterclockwise as RFC 7946 asks.
        $statement = $this->pdo->prepare('
            SELECT id, ST_AsGeoJSON(ST_ForcePolygonCCW(ST_Transform(geom, 4326)), 7)
            FROM parcel WHERE id = ANY (CAST(:ids AS bigint[]))
        ');
        $statement->execute(['ids' => self::literal($ids)]);

        /** @var array<int, string> */
        return $statement->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /**
     * @param list<int> $ids
     */
    private static function literal(array $ids): string
    {
        return '{' . implode(',', $ids) . '}';
    }
}
