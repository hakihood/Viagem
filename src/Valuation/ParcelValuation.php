<?php

declare(strict_types=1);

namespace Viagem\Valuation;

use PDO;

/**
 * The základní cena podle BPEJ of a parcel per vyhláška 441/2013 Sb. § 6 odst. 1 to 3: for
 * druhy pozemku 2 to 7 the sum of the area of each bonitovaný díl times the price of its
 * BPEJ. Without the surcharges and deductions of § 6 odst. 4, and assuming the územní plán
 * keeps the land agricultural, which we cannot know.
 *
 * The areas of the díly are those after closing the rounding gap of 1 or 2 m² against the
 * parcel area (see RowMapper), so a fully covered parcel is priced on its whole area.
 *
 * @phpstan-type Part array{code: string, area: int, price: float|null, protectionClass: int|null, value: float|null}
 * @phpstan-type Valuation array{
 *     basePrice: float|null,
 *     notDeterminable: 'landType'|'noBpej'|null,
 *     uncoveredArea: int,
 *     protectionClasses: list<int>,
 *     parts: list<Part>,
 * }
 */
final readonly class ParcelValuation
{
    /** Druhy pozemku priced from BPEJ: orná půda to trvalý travní porost. */
    public const string PRICED_LAND_TYPES = '2, 3, 4, 5, 6, 7';

    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @param int $id the RÚIAN id of the parcel
     * @return Valuation|null null for an unknown parcel
     */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(sprintf('
            SELECT p.land_type IN (%s) AS priced_land_type, p.area, coalesce(json_agg(json_build_object(
                \'code\', b.bpej,
                \'area\', b.area,
                \'price\', pr.price,
                \'protectionClass\', pc.class,
                \'value\', b.area * pr.price
            ) ORDER BY b.position) FILTER (WHERE b.parcel_id IS NOT NULL), \'[]\') AS parts
            FROM parcel p
            LEFT JOIN bpej_part b ON b.parcel_id = p.id
            LEFT JOIN bpej_price pr ON pr.code = b.bpej
            LEFT JOIN bpej_protection_class pc ON pc.code = b.bpej
            WHERE p.id = :id
            GROUP BY p.id
        ', self::PRICED_LAND_TYPES));
        $statement->execute(['id' => $id]);
        /** @var array{priced_land_type: bool, area: int, parts: string}|false $row */
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        /** @var list<Part> $parts */
        $parts = json_decode($row['parts'], associative: true, flags: JSON_THROW_ON_ERROR);
        $priced = array_values(array_filter($parts, static fn(array $part): bool => $part['value'] !== null));
        $pricedArea = array_sum(array_column($priced, 'area'));
        $classes = array_values(array_unique(array_filter(
            array_column($parts, 'protectionClass'),
            static fn(?int $class): bool => $class !== null,
        )));
        sort($classes);

        $notDeterminable = match (true) {
            !$row['priced_land_type'] => 'landType',
            $priced === [] => 'noBpej',
            default => null,
        };

        return [
            'basePrice' => $notDeterminable === null
                ? round(array_sum(array_column($priced, 'value')), precision: 2)
                : null,
            'notDeterminable' => $notDeterminable,
            'uncoveredArea' => max(0, $row['area'] - $pricedArea),
            'protectionClasses' => $classes,
            'parts' => $parts,
        ];
    }
}
