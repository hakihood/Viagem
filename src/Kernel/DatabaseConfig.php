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
    public function __construct(
        public string $host,
        public int $port,
        public string $database,
        public string $user,
        #[SensitiveParameter]
        public string $password,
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
        );
    }

    public function withDatabase(string $database): self
    {
        return new self($this->host, $this->port, $database, $this->user, $this->password);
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
            ],
        );
    }
}
