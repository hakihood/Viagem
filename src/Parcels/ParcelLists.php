<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use PDO;
use Viagem\Valuation\ParcelValuation;

/**
 * Reads the parcels of a list from the imported data. The map cannot do this from its
 * tiles: far tiles round the area and carry small parcels without an id (ADR 0009).
 *
 * @phpstan-import-type SelectedParcel from ParcelList
 */
final readonly class ParcelLists
{
    public function __construct(
        private PDO $pdo,
        private ParcelValuation $valuation,
    ) {}

    /**
     * @param list<int> $ids RÚIAN ids
     */
    public function find(array $ids): ParcelList
    {
        $statement = $this->pdo->prepare('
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
                s.status
            FROM parcel p
            JOIN cadastral_area ca ON ca.code = p.cadastral_area_code
            JOIN municipality m ON m.code = ca.municipality_code
            JOIN land_type lt ON lt.code = p.land_type
            LEFT JOIN acquisition_status s ON s.parcel_id = p.id
            WHERE p.id = ANY (CAST(:ids AS bigint[]))
            ORDER BY ca.name, ca.code, p.numbering_type, p.number, p.subdivision NULLS FIRST, p.id
        ');
        $statement->execute(['ids' => '{' . implode(',', $ids) . '}']);

        /** @var list<array{
         *     id: int,
         *     label: string,
         *     number: int,
         *     subdivision: int|null,
         *     cadastralArea: string,
         *     cadastralAreaCode: int,
         *     municipality: string,
         *     area: int,
         *     landType: string,
         *     status: string|null,
         * }> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $prices = $this->valuation->basePrices(array_column($rows, 'id'));
        /** @var list<SelectedParcel> $parcels */
        $parcels = array_map(static fn(array $row): array => [
            ...$row,
            'basePrice' => $prices[$row['id']] ?? null,
        ], $rows);

        return new ParcelList($parcels, count(array_unique($ids)) - count($parcels));
    }
}
