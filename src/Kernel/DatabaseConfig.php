<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use PDO;
use Pdo\Pgsql;
use SensitiveParameter;

/**
 * How to reach PostgreSQL, read from the DB_* environment variables.
 */
final readonly class DatabaseConfig
{
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public string $host,
        public int $port,
        public string $database,
        public string $user,
        #[SensitiveParameter]
        public string $password,
        public bool $sharedConnections = false,
    ) {}

    /**
     * @param array<string, string> $environment
     */
    public static function fromEnvironment(array $environment): self
    {
        return new self(
            host: $environment['DB_HOST'] ?? 'localhost',
            port: (int) ($environment['DB_PORT'] ?? '5432'),
            database: $environment['DB_NAME'] ?? 'viagem',
            user: $environment['DB_USER'] ?? 'viagem',
            password: $environment['DB_PASSWORD'] ?? '',
            // Behind a pooler in transaction mode every transaction may run on another connection.
            // Only the web app may use one, console commands hold locks of a session.
            sharedConnections: ($environment['DB_POOL_MODE'] ?? '') === 'transaction',
        );
    }

    public function withDatabase(string $database): self
    {
        return new self($this->host, $this->port, $database, $this->user, $this->password, $this->sharedConnections);
    }

    public function connect(): Pgsql
    {
        return new Pgsql(
            sprintf('pgsql:host=%s;port=%d;dbname=%s', $this->host, $this->port, $this->database),
            $this->user,
            $this->password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                // A prepared statement stays on the connection that prepared it.
                Pgsql::ATTR_DISABLE_PREPARES => $this->sharedConnections,
            ],
        );
    }
}
