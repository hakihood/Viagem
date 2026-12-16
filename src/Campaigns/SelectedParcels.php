<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use PDO;
use Viagem\Valuation\ParcelValuation;

/**
 * Reads the parcels of a selection from the imported data. The map cannot do this from its
 * tiles: far tiles round the area and carry small parcels without an id (ADR 0009).
 *
 * label is the parcelní číslo as people write it, for example "st. 11/4", basePrice the
 * základní cena podle BPEJ in Kč, null when it cannot be determined, and status a value of
 * AcquisitionStatus.
 *
 * @phpstan-type SelectedParcel array{
 *     id: int,
 *     label: string,
 *     number: int,
 *     subdivision: int|null,
 *     cadastralArea: string,
 *     cadastralAreaCode: int,
 *     municipality: string,
 *     area: int,
 *     landType: string,
 *     basePrice: float|null,
 *     status: string|null,
 * }
 */
final readonly class SelectedParcels
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @param list<int> $ids RÚIAN ids
     * @return list<SelectedParcel> those we know, by katastrální území and parcelní číslo
     */
    public function find(array $ids): array
    {
        // The price is the one of ParcelValuation, for many parcels at once.
        $statement = $this->pdo->prepare(sprintf('
            SELECT
                p.id,
                p.label,
                p.number,
                p.subdivision,
                ca.name AS "cadastralArea",
                ca.code AS "cadastralAreaCode",
                m.name AS municipality,
                p.area,
                lt.name AS "landType",
                CASE WHEN p.land_type IN (%s) THEN (
                    SELECT round(sum(b.area * pr.price), 2)::float8
                    FROM bpej_part b JOIN bpej_price pr ON pr.code = b.bpej
                    WHERE b.parcel_id = p.id
                ) END AS "basePrice",
                s.status
            FROM parcel p
            JOIN cadastral_area ca ON ca.code = p.cadastral_area_code
            JOIN municipality m ON m.code = ca.municipality_code
            JOIN land_type lt ON lt.code = p.land_type
            LEFT JOIN acquisition_status s ON s.parcel_id = p.id
            WHERE p.id = ANY (CAST(:ids AS bigint[]))
            ORDER BY ca.name, ca.code, p.numbering_type, p.number, p.subdivision NULLS FIRST, p.id
        ', ParcelValuation::PRICED_LAND_TYPES));
        $statement->execute(['ids' => self::literal($ids)]);

        /** @var list<SelectedParcel> */
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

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
