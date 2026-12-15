<?php

declare(strict_types=1);

namespace Viagem\Valuation;

use PDO;

/**
 * The admin attributes of all parcels with bonitované díly, for feature state on the map.
 * Column wise, so the whole okres stays small: the n-th value of each list belongs to the
 * n-th id.
 *
 * @phpstan-type Attributes array{
 *     ids: list<int>,
 *     basePrice: list<int|null>,
 *     protectionClasses: list<string>,
 *     bpej: list<string>,
 * }
 */
final readonly class ParcelAttributes
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @return Attributes basePrice is the základní cena podle BPEJ in whole Kč, null when it cannot be
     *     determined, protectionClasses the digits of the třídy ochrany of the díly ("14" for I and IV)
     *     and bpej the codes of the díly separated by commas
     */
    public function all(): array
    {
        $statement = $this->pdo->prepare(sprintf("
            WITH parcel_attributes AS (
                SELECT
                    p.id,
                    CASE WHEN p.land_type IN (%s) THEN round(sum(b.area * pr.price))::bigint END AS base_price,
                    coalesce(string_agg(DISTINCT pc.class::text, '' ORDER BY pc.class::text), '') AS classes,
                    string_agg(b.bpej, ',' ORDER BY b.position) AS bpej
                FROM parcel p
                JOIN bpej_part b ON b.parcel_id = p.id
                LEFT JOIN bpej_price pr ON pr.code = b.bpej
                LEFT JOIN bpej_protection_class pc ON pc.code = b.bpej
                GROUP BY p.id
            )
            SELECT json_build_object(
                'ids', coalesce(json_agg(id ORDER BY id), '[]'),
                'basePrice', coalesce(json_agg(base_price ORDER BY id), '[]'),
                'protectionClasses', coalesce(json_agg(classes ORDER BY id), '[]'),
                'bpej', coalesce(json_agg(bpej ORDER BY id), '[]')
            )
            FROM parcel_attributes
        ", ParcelValuation::PRICED_LAND_TYPES));
        $statement->execute();

        /** @var Attributes */
        return json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);
    }
}
