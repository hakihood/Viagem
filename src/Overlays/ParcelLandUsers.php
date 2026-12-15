<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use PDO;

/**
 * The díly půdních bloků on a parcel with their uživatel půdy, for the admin only (ADR 0004).
 * The uživatel půdy is the number ID_UZ of LPIS, the SHP export has no names.
 *
 * @phpstan-type LandUserBlock array{block: string, culture: string, area: int, landUser: int|null, landUserArea: float|null}
 */
final readonly class ParcelLandUsers
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @param int $id the RÚIAN id of the parcel
     * @return list<LandUserBlock> each díl with its overlap in m², and the area in hectares (VYMERA) of all
     *     díly of its uživatel půdy in the imported okres
     */
    public function find(int $id): array
    {
        $statement = $this->pdo->prepare("
            SELECT coalesce(json_agg(json_build_object(
                'block', b.square || ' ' || b.code,
                'culture', b.culture_name,
                'area', l.area,
                'landUser', b.user_id,
                'landUserArea', (SELECT sum(u.area_ha) FROM lpis_block u WHERE u.user_id = b.user_id)
            ) ORDER BY l.area DESC, b.id), '[]')
            FROM parcel_lpis_block l JOIN lpis_block b ON b.id = l.block_id
            WHERE l.parcel_id = :id
        ");
        $statement->execute(['id' => $id]);

        /** @var list<LandUserBlock> */
        return json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);
    }
}
