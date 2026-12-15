<?php

declare(strict_types=1);

namespace Viagem\Tests\Support\ProbeModule;

use League\Route\Router;
use Override;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Viagem\Kernel\Container;
use Viagem\Kernel\Json;
use Viagem\Kernel\Module;

/**
 * A module that exists only in tests, to prove a module plugs in by registration alone.
 */
final class ProbeModule implements Module
{
    #[Override]
    public function wire(Container $container): void {}

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->get('/api/probe', static function (ServerRequestInterface $request) use (
            $container,
        ): ResponseInterface {
            $statement = $container->get(PDO::class)->prepare('SELECT label FROM probe ORDER BY id');
            $statement->execute();

            return Json::response(['labels' => $statement->fetchAll(PDO::FETCH_COLUMN)]);
        });
    }

    #[Override]
    public function commands(Container $container): array
    {
        return [];
    }

    #[Override]
    public function migrationsDirectory(): string
    {
        return __DIR__ . '/migrations';
    }
}
