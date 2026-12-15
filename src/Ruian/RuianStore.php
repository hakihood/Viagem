<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Closure;
use PDO;
use Pdo\Pgsql;
use Throwable;

/**
 * Writes RÚIAN rows to the database. Rows are staged in temporary tables and then
 * merged in one transaction, so nothing is visible until the whole batch is in.
 */
final readonly class RuianStore
{
    /** Arcs become lines that stay within one centimetre, the precision of the source. */
    private const float ARC_TOLERANCE = 0.01;

    /** Serialises imports and syncs, for example the monthly import and the nightly sync. */
    private const int LOCK_KEY = 72_616_701;

    public function __construct(
        private Pgsql $pdo,
    ) {}

    /**
     * Runs $work while no other import or sync runs, waiting for one that does.
     *
     * @template T
     * @param Closure(): T $work
     * @return T
     */
    public function exclusively(Closure $work): mixed
    {
        $this->pdo->exec(sprintf('SELECT pg_advisory_lock(%d)', self::LOCK_KEY));
        try {
            return $work();
        } finally {
            $this->pdo->exec(sprintf('SELECT pg_advisory_unlock(%d)', self::LOCK_KEY));
        }
    }

    /**
     * Stores everything RÚIAN says about one obec. What the rows no longer contain is deleted.
     *
     * @param iterable<RuianRow> $rows
     * @return array<value-of<RuianTable>, int> number of rows per table
     */
    public function replaceMunicipality(int $municipality, iterable $rows): array
    {
        $this->pdo->beginTransaction();
        try {
            $counts = new StagingTables($this->pdo)->fill($rows);
            $this->merge();
            $this->deleteMissing($municipality);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();

            throw $exception;
        }

        return $counts;
    }

    /**
     * @return list<int> the codes of the imported katastrální území
     */
    public function cadastralAreas(): array
    {
        $statement = $this->pdo->prepare('SELECT code FROM cadastral_area ORDER BY code');
        $statement->execute();

        /** @var list<int> */
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Applies one change file: stores its parcels, which replace ours or are new, and
     * deletes the parcels it lists as zaniklé.
     *
     * @param iterable<RuianRow> $rows parcels in the imported katastrální území, with their bonitované díly
     * @param list<int> $deleted ids of zaniklé parcels, of the whole country
     */
    public function applyChanges(iterable $rows, array $deleted): ChangeCounts
    {
        $this->pdo->beginTransaction();
        try {
            $changed = new StagingTables($this->pdo)->fill($rows)[RuianTable::Parcel->value];
            $added = $this->count('
                SELECT count(*) FROM parcel_staged staged WHERE NOT EXISTS (SELECT FROM parcel WHERE id = staged.id)
            ');
            $this->merge();

            $delete = $this->pdo->prepare('DELETE FROM parcel WHERE id = ANY(CAST(:ids AS bigint[]))');
            $delete->execute(['ids' => sprintf('{%s}', implode(',', $deleted))]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();

            throw $exception;
        }

        return new ChangeCounts(added: $added, updated: $changed - $added, deleted: $delete->rowCount());
    }

    private function count(string $sql): int
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /**
     * Inserts the staged rows and updates those we already have.
     */
    private function merge(): void
    {
        foreach (RuianTable::cases() as $table) {
            $name = $table->value;
            if ($table === RuianTable::BpejPart) {
                $this->pdo->exec('DELETE FROM bpej_part USING parcel_staged WHERE parcel_id = parcel_staged.id');
            }

            $columns = $table->columns();
            $values = array_map(
                static fn(string $column): string => match (true) {
                    $column !== 'geom', $table === RuianTable::AddressPoint => $column,
                    // Symmetric, so neighbours that share an arc get the same points from either direction.
                    default => sprintf('ST_CurveToLine(geom, %F, 1, 1)', self::ARC_TOLERANCE),
                },
                $columns,
            );
            $updates = array_map(
                static fn(string $column): string => sprintf('%1$s = excluded.%1$s', $column),
                array_slice($columns, offset: 1),
            );

            $this->pdo->exec(sprintf(
                'INSERT INTO %1$s (%2$s) SELECT %3$s FROM %1$s_staged %4$s',
                $name,
                implode(', ', $columns),
                implode(', ', $values),
                $table === RuianTable::BpejPart
                    ? ''
                    : sprintf('ON CONFLICT (%s) DO UPDATE SET %s', $columns[0], implode(', ', $updates)),
            ));
        }
    }

    private function deleteMissing(int $municipality): void
    {
        foreach (array_reverse(RuianTable::cases()) as $table) {
            $owned = $table->ownedByMunicipality();
            if ($owned === null) {
                continue;
            }

            $key = $table->columns()[0];
            $this->pdo
                ->prepare(sprintf(
                    'DELETE FROM %1$s WHERE %2$s AND NOT EXISTS (
                        SELECT FROM %1$s_staged staged WHERE staged.%3$s = %1$s.%3$s)',
                    $table->value,
                    $owned,
                    $key,
                ))
                ->execute(['municipality' => $municipality]);
        }
    }
}
