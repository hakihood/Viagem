<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use PDO;

/**
 * What the overlays say about one parcel. Everything here is public.
 *
 * @phpstan-type Overlays array{
 *     lpis: list<array{block: string, culture: string, area: int}>,
 * }
 */
final readonly class ParcelOverlays
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @param int $id the RÚIAN id of the parcel
     * @return Overlays
     */
    public function find(int $id): array
    {
        $statement = $this->pdo->prepare("
            SELECT json_build_object(
                'lpis', coalesce((
                    SELECT json_agg(json_build_object(
                        'block', b.square || ' ' || b.code,
                        'culture', b.culture_name,
                        'area', l.area
                    ) ORDER BY l.area DESC, b.id)
                    FROM parcel_lpis_block l JOIN lpis_block b ON b.id = l.block_id
                    WHERE l.parcel_id = :id
                ), '[]')
            )
        ");
        $statement->execute(['id' => $id]);

        /** @var Overlays */
        return json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);
    }
}
