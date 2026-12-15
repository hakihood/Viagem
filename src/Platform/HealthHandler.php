<?php

declare(strict_types=1);

namespace Viagem\Platform;

use Override;
use PDOException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\DatabaseConfig;
use Viagem\Kernel\Json;

/**
 * GET /api/health: whether the app can reach its database. It opens its own
 * connection, so it reports the database as it is now, even when the worker's
 * shared connection went stale.
 */
final readonly class HealthHandler implements RequestHandlerInterface
{
    public function __construct(
        private DatabaseConfig $database,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $this->database->connect()->query('SELECT 1');
        } catch (PDOException) {
            return Json::response(['status' => 'unavailable', 'database' => 'unreachable'], 503);
        }

        return Json::response(['status' => 'ok', 'database' => 'ok']);
    }
}
