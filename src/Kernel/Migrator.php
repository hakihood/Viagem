<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use LogicException;
use PDO;
use Throwable;

/**
 * Applies the SQL migrations of every registered module, in version order, each once.
 */
final readonly class Migrator
{
    /**
     * Serialises concurrent runs, for example two containers starting at once. A number of
     * its own, so that a container that starts during an import of RÚIAN does not wait for it.
     */
    private const int LOCK_KEY = 72_616_703;

    /**
     * @param list<string> $directories migration directories of the registered modules
     */
    public function __construct(
        private PDO $pdo,
        private array $directories,
    ) {}

    /**
     * @param callable(string): void $onApplied called with the version of each applied migration
     */
    public function migrate(callable $onApplied): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
            version text PRIMARY KEY,
            applied_at timestamptz NOT NULL DEFAULT now()
        )');
        $this->pdo->exec(sprintf('SELECT pg_advisory_lock(%d)', self::LOCK_KEY));

        try {
            $applied = $this->appliedVersions();
            foreach ($this->migrations() as $migration) {
                if (in_array($migration->version, $applied, strict: true)) {
                    continue;
                }

                $this->apply($migration);
                $onApplied($migration->version);
            }
        } finally {
            $this->pdo->exec(sprintf('SELECT pg_advisory_unlock(%d)', self::LOCK_KEY));
        }
    }

    /**
     * @return list<Migration> every migration of the registered modules, sorted by version
     */
    private function migrations(): array
    {
        $migrations = [];
        foreach ($this->directories as $directory) {
            $paths = glob($directory . '/*.sql');
            if ($paths === false) {
                throw new LogicException(sprintf('Cannot list migrations in %s.', $directory));
            }

            foreach ($paths as $path) {
                $migration = Migration::fromFile($path);
                if (array_key_exists($migration->version, $migrations)) {
                    throw new LogicException(sprintf('Two migrations share version %s.', $migration->version));
                }
                $migrations[$migration->version] = $migration;
            }
        }
        ksort($migrations, SORT_STRING);

        return array_values($migrations);
    }

    /**
     * @return list<string>
     */
    private function appliedVersions(): array
    {
        $statement = $this->pdo->query('SELECT version FROM schema_migrations');
        if ($statement === false) {
            throw new LogicException('Cannot read applied migrations.');
        }

        /** @var list<string> */
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    private function apply(Migration $migration): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec($migration->sql());
            $this->pdo
                ->prepare('INSERT INTO schema_migrations (version) VALUES (:version)')
                ->execute(['version' => $migration->version]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();

            throw $exception;
        }
    }
}
