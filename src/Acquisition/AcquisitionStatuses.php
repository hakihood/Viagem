<?php

declare(strict_types=1);

namespace Viagem\Acquisition;

use PDO;
use Viagem\Kernel\Clock;

/**
 * The stav výkupu of parcels and the history of its changes.
 *
 * @phpstan-type Change array{status: string|null, changedAt: string, username: string}
 * @phpstan-type StatusMap array{ids: list<int>, statuses: list<string>, points: list<array{float, float}>}
 */
final readonly class AcquisitionStatuses
{
    public function __construct(
        private PDO $pdo,
        private Clock $clock,
    ) {}

    /**
     * @param int $parcelId the RÚIAN id
     * @return array{status: string|null, history: list<Change>} the newest change first
     */
    public function of(int $parcelId): array
    {
        $statement = $this->pdo->prepare("
            SELECT json_build_object(
                'status', (SELECT status FROM acquisition_status WHERE parcel_id = :id),
                'history', (
                    SELECT coalesce(json_agg(json_build_object(
                        'status', status,
                        'changedAt', to_char(changed_at AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS\"+00:00\"'),
                        'username', username
                    ) ORDER BY id DESC), '[]')
                    FROM acquisition_status_change WHERE parcel_id = :id
                )
            )
        ");
        $statement->execute(['id' => $parcelId]);

        /** @var array{status: string|null, history: list<Change>} */
        return json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Sets the stav of a parcel, or removes it with null. The same stav again is no change.
     *
     * @return bool whether we know the parcel
     */
    public function set(int $parcelId, ?AcquisitionStatus $status, string $username): bool
    {
        $known = $this->pdo->prepare('SELECT 1 FROM parcel WHERE id = :id');
        $known->execute(['id' => $parcelId]);
        if ($known->fetchColumn() === false) {
            return false;
        }

        $change = $status instanceof AcquisitionStatus
            ? 'INSERT INTO acquisition_status AS current (parcel_id, status) VALUES (:id, :status)
               ON CONFLICT (parcel_id) DO UPDATE SET status = excluded.status WHERE current.status <> excluded.status
               RETURNING parcel_id, status'
            : 'DELETE FROM acquisition_status WHERE parcel_id = :id RETURNING parcel_id, NULL AS status';
        $this->record($change, $username, [
            'id' => $parcelId,
            ...($status instanceof AcquisitionStatus ? ['status' => $status->value] : []),
        ]);

        return true;
    }

    /**
     * Marks parcels as osloveno, but only those with no stav or zájem, so a later stav is
     * never overwritten. Parcels the cadastre cancelled are left out.
     *
     * @param list<int> $parcelIds RÚIAN ids
     * @return int how many parcels changed
     */
    public function markContacted(array $parcelIds, string $username): int
    {
        return $this->record('INSERT INTO acquisition_status AS current (parcel_id, status)
             SELECT id, :contacted FROM parcel WHERE id = ANY (CAST(:ids AS bigint[])) ORDER BY id
             ON CONFLICT (parcel_id) DO UPDATE SET status = excluded.status WHERE current.status = :interest
             RETURNING parcel_id, status', $username, [
            'ids' => '{' . implode(',', $parcelIds) . '}',
            'contacted' => AcquisitionStatus::Contacted->value,
            'interest' => AcquisitionStatus::Interest->value,
        ]);
    }

    /**
     * Only the parcels that have a stav, column wise as the map applies them: the n-th
     * value of each list belongs to the n-th id. The points are [longitude, latitude].
     *
     * @return StatusMap
     */
    public function map(): array
    {
        $statement = $this->pdo->prepare("
            SELECT json_build_object(
                'ids', coalesce(json_agg(p.id ORDER BY p.id), '[]'),
                'statuses', coalesce(json_agg(s.status ORDER BY p.id), '[]'),
                'points', coalesce(json_agg(json_build_array(
                    round(ST_X(point)::numeric, 6), round(ST_Y(point)::numeric, 6)
                ) ORDER BY p.id), '[]')
            )
            FROM acquisition_status s
            JOIN parcel p ON p.id = s.parcel_id
            CROSS JOIN ST_Transform(p.definition_point, 4326) AS point
        ");
        $statement->execute();

        /** @var StatusMap */
        return json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Runs a change and writes what it really changed to the history, in one statement, so
     * two admins at once cannot leave the history and the current stav apart.
     *
     * @param string $change a statement that returns parcel_id and status of every changed parcel
     * @param array<string, int|string> $parameters
     */
    private function record(string $change, string $username, array $parameters): int
    {
        $statement = $this->pdo->prepare(sprintf('
            WITH changed AS (%s)
            INSERT INTO acquisition_status_change (parcel_id, status, changed_at, username)
            SELECT parcel_id, status, :changed_at, :username FROM changed
        ', $change));
        $statement->execute([
            ...$parameters,
            'changed_at' => $this->clock->now()->format(DATE_ATOM),
            'username' => $username,
        ]);

        return $statement->rowCount();
    }
}
