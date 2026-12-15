<?php

declare(strict_types=1);

namespace Viagem\Platform;

use DateTimeImmutable;
use PDO;

/**
 * How fresh each imported dataset is. Every import records its dataset here.
 */
final readonly class Datasets
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @param string $name short English name, for example "ruian"
     * @param DateTimeImmutable $date the day the data describe, as stated by their source
     */
    public function record(string $name, DateTimeImmutable $date): void
    {
        $this->pdo->prepare('
                INSERT INTO dataset (name, dataset_date) VALUES (:name, :date)
                ON CONFLICT (name) DO UPDATE SET dataset_date = excluded.dataset_date, imported_at = now()
            ')->execute(['name' => $name, 'date' => $date->format('Y-m-d')]);
    }

    /**
     * @return array<string, array{date: string}> by dataset name
     */
    public function all(): array
    {
        $statement = $this->pdo->prepare('SELECT name, dataset_date FROM dataset ORDER BY name');
        $statement->execute();
        /** @var array<string, string> $dates */
        $dates = $statement->fetchAll(PDO::FETCH_KEY_PAIR);

        return array_map(static fn(string $date): array => ['date' => $date], $dates);
    }
}
