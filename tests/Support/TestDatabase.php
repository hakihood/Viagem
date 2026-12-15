<?php

declare(strict_types=1);

namespace Viagem\Tests\Support;

use Pdo\Pgsql;
use Viagem\Kernel\DatabaseConfig;

/**
 * The test database: created on first use, emptied before every test.
 */
final class TestDatabase
{
    private static bool $created = false;

    public static function reset(): void
    {
        $config = DatabaseConfig::fromEnvironment(getenv());

        if (!self::$created) {
            self::createIfMissing($config);
            self::$created = true;
        }

        $pdo = $config->connect();
        $pdo->exec('DROP SCHEMA IF EXISTS public CASCADE');
        $pdo->exec('CREATE SCHEMA public');
    }

    /**
     * A connection of its own, to look at what the app stored.
     */
    public static function connect(): Pgsql
    {
        return DatabaseConfig::fromEnvironment(getenv())->connect();
    }

    private static function createIfMissing(DatabaseConfig $config): void
    {
        $server = $config->withDatabase('postgres')->connect();
        $statement = $server->prepare('SELECT 1 FROM pg_database WHERE datname = :name');
        $statement->execute(['name' => $config->database]);

        if ($statement->fetchColumn() === false) {
            $server->exec(sprintf('CREATE DATABASE %s', self::quoteIdentifier($config->database)));
        }
    }

    private static function quoteIdentifier(string $identifier): string
    {
        return '"' . str_replace(search: '"', replace: '""', subject: $identifier) . '"';
    }
}
