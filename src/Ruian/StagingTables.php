<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Pdo\Pgsql;

/**
 * Temporary tables named <table>_staged that hold the rows of one import until they are
 * merged. They live until the end of the transaction.
 */
final readonly class StagingTables
{
    /** Rows held in PHP memory before they are sent to the database. */
    private const int CHUNK = 5_000;

    public function __construct(
        private Pgsql $pdo,
    ) {}

    /**
     * Creates the tables and streams the rows in with COPY.
     *
     * @param iterable<RuianRow> $rows
     * @return array<value-of<RuianTable>, int> number of rows per table
     */
    public function fill(iterable $rows): array
    {
        $counts = [];
        $chunks = [];
        foreach (RuianTable::cases() as $table) {
            $this->create($table);
            $counts[$table->value] = 0;
            $chunks[$table->value] = [];
        }

        foreach ($rows as $row) {
            $name = $row->table->value;
            $counts[$name]++;
            $chunks[$name][] = self::copyLine($row->values);
            if (count($chunks[$name]) === self::CHUNK) {
                $this->copy($name, $chunks[$name]);
                $chunks[$name] = [];
            }
        }
        foreach ($chunks as $name => $lines) {
            $this->copy($name, $lines);
        }

        return $counts;
    }

    private function create(RuianTable $table): void
    {
        $columns = $table->columns();
        $this->pdo->exec(sprintf(
            'CREATE TEMPORARY TABLE %1$s_staged ON COMMIT DROP AS SELECT %2$s FROM %1$s WITH NO DATA',
            $table->value,
            implode(', ', $columns),
        ));
        if (in_array('geom', $columns, strict: true)) {
            // Accepts arcs, which the final column does not.
            $this->pdo->exec(sprintf('ALTER TABLE %s_staged ALTER geom TYPE geometry', $table->value));
        }
    }

    /**
     * @param list<string> $lines
     */
    private function copy(string $table, array $lines): void
    {
        if ($lines !== []) {
            $this->pdo->copyFromArray($table . '_staged', $lines);
        }
    }

    /**
     * @param list<string|int|null> $values
     */
    private static function copyLine(array $values): string
    {
        return implode("\t", array_map(static fn(string|int|null $value): string => $value === null
            ? '\\N'
            : addcslashes((string) $value, characters: "\\\t\n\r"), $values));
    }
}
