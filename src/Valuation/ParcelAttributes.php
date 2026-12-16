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
        private ParcelValuation $valuation,
    ) {}

    /**
     * @return Attributes basePrice is the základní cena podle BPEJ in whole Kč, null when it cannot be
     *     determined, protectionClasses the digits of the třídy ochrany of the díly ("14" for I and IV)
     *     and bpej the codes of the díly separated by commas
     */
    public function all(): array
    {
        $statement = $this->pdo->prepare("
            WITH parcel_attributes AS (
                SELECT
                    p.id,
                    coalesce(string_agg(DISTINCT pc.class::text, '' ORDER BY pc.class::text), '') AS classes,
                    string_agg(b.bpej, ',' ORDER BY b.position) AS bpej
                FROM parcel p
                JOIN bpej_part b ON b.parcel_id = p.id
                LEFT JOIN bpej_protection_class pc ON pc.code = b.bpej
                GROUP BY p.id
            )
            SELECT json_build_object(
                'ids', coalesce(json_agg(id ORDER BY id), '[]'),
                'protectionClasses', coalesce(json_agg(classes ORDER BY id), '[]'),
                'bpej', coalesce(json_agg(bpej ORDER BY id), '[]')
            )
            FROM parcel_attributes
        ");
        $statement->execute();

        /** @var array{ids: list<int>, protectionClasses: list<string>, bpej: list<string>} $attributes */
        $attributes = json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);
        $prices = $this->valuation->basePrices(null, decimals: 0);

        return [
            'ids' => $attributes['ids'],
            'basePrice' => array_map(static fn(int $id): ?int => isset($prices[$id])
                ? (int) $prices[$id]
                : null, $attributes['ids']),
            'protectionClasses' => $attributes['protectionClasses'],
            'bpej' => $attributes['bpej'],
        ];
    }
}
