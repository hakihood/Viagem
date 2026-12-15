<?php

declare(strict_types=1);

namespace Viagem\Platform;

use Override;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * GET /api/health: whether the app can reach its database.
 */
final readonly class HealthHandler implements RequestHandlerInterface
{
    public function __construct(
        private PDO $pdo,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $this->pdo->query('SELECT 1');

        return Json::response(['status' => 'ok', 'database' => 'ok']);
    }
}
