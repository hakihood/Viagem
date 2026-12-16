<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use PDO;
use Viagem\Kernel\Clock;

/**
 * The stored kampaně.
 */
final readonly class Campaigns
{
    private const string CREATED_AT = "to_char(c.created_at AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS\"+00:00\"')";

    public function __construct(
        private PDO $pdo,
        private Clock $clock,
    ) {}

    /**
     * @param list<int> $parcelIds RÚIAN ids
     * @return int|null the id of the new kampaň, or null when we know none of the parcels
     */
    public function create(array $parcelIds): ?int
    {
        $statement = $this->pdo->prepare('
            WITH known AS (
                SELECT id FROM parcel WHERE id = ANY (CAST(:ids AS bigint[]))
            ), created AS (
                INSERT INTO campaign (created_at) SELECT :created_at WHERE EXISTS (SELECT 1 FROM known) RETURNING id
            )
            INSERT INTO campaign_parcel (campaign_id, parcel_id)
            SELECT created.id, known.id FROM created CROSS JOIN known
            RETURNING campaign_id
        ');
        $statement->execute([
            'ids' => '{' . implode(',', $parcelIds) . '}',
            'created_at' => $this->clock->now()->format(DATE_ATOM),
        ]);
        $id = $statement->fetchColumn();

        return is_int($id) ? $id : null;
    }

    /**
     * @return list<array<string, mixed>> every kampaň, newest first
     */
    public function list(): array
    {
        $statement = $this->pdo->prepare(sprintf("
            SELECT coalesce(json_agg(json_build_object(
                'id', c.id,
                'createdAt', %s,
                'count', t.count,
                'area', t.area,
                'cadastralAreas', t.cadastral_areas
            ) ORDER BY c.created_at DESC, c.id DESC), '[]')
            FROM campaign c
            CROSS JOIN LATERAL (
                SELECT
                    count(*) AS count,
                    coalesce(sum(p.area), 0) AS area,
                    coalesce(json_agg(DISTINCT ca.name), '[]') AS cadastral_areas
                FROM campaign_parcel cp
                JOIN parcel p ON p.id = cp.parcel_id
                JOIN cadastral_area ca ON ca.code = p.cadastral_area_code
                WHERE cp.campaign_id = c.id
            ) AS t
        ", self::CREATED_AT));
        $statement->execute();

        /** @var list<array<string, mixed>> */
        return json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Deletes the kampaň, and its parcels with it (ON DELETE CASCADE).
     *
     * @return bool whether the kampaň existed
     */
    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM campaign WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    public function find(int $id): ?Campaign
    {
        $statement = $this->pdo->prepare(sprintf('
            SELECT %s AS created_at, (
                SELECT json_agg(parcel_id ORDER BY parcel_id) FROM campaign_parcel WHERE campaign_id = c.id
            ) AS parcels
            FROM campaign c WHERE c.id = :id
        ', self::CREATED_AT));
        $statement->execute(['id' => $id]);
        /** @var array{created_at: string, parcels: string}|false $row */
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        /** @var list<int> $parcels */
        $parcels = json_decode($row['parcels'], flags: JSON_THROW_ON_ERROR);

        return new Campaign($id, $row['created_at'], $parcels);
    }
}
