<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use PDO;
use Throwable;

/**
 * Which díly půdních bloků lie on which parcel. They are worked out again whenever the
 * parcels or the díly change.
 */
final readonly class LpisLinks
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * Replaces all links in one transaction, so readers never see them half done.
     */
    public function recompute(): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->replace();
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();

            throw $exception;
        }
    }

    /**
     * Links every parcel to the díly on it, see ParcelOverlays::COUNTS for which overlaps
     * count. Runs in the transaction of the caller.
     */
    public function replace(): void
    {
        $this->pdo->exec('DELETE FROM parcel_lpis_block');
        $this->pdo->exec(sprintf('
            INSERT INTO parcel_lpis_block (parcel_id, block_id, area)
            SELECT parcel_id, block_id, round(area)::integer
            FROM (
                SELECT p.id AS parcel_id, b.id AS block_id, p.area AS parcel_area,
                    ST_Area(ST_Intersection(p.geom, b.geom)) AS area
                FROM parcel p
                JOIN lpis_block b ON b.geom && p.geom AND ST_Intersects(b.geom, p.geom)
            ) AS overlap
            WHERE %s
        ', ParcelOverlays::COUNTS));
    }
}
