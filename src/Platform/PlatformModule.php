<?php

declare(strict_types=1);

namespace Viagem\Platform;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Kernel\Container;
use Viagem\Kernel\DatabaseConfig;
use Viagem\Kernel\LazyHandler;
use Viagem\Kernel\Module;

/**
 * Cross cutting basics every other module relies on: the health check and the dates of the imported datasets.
 */
final class PlatformModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->set(
            HealthHandler::class,
            static fn(Container $c): HealthHandler => new HealthHandler($c->get(DatabaseConfig::class)),
        );
        $container->set(Datasets::class, static fn(Container $c): Datasets => new Datasets($c->get(PDO::class)));
        $container->set(
            DatasetsHandler::class,
            static fn(Container $c): DatasetsHandler => new DatasetsHandler($c->get(Datasets::class)),
        );
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->get('/api/health', new LazyHandler($container, HealthHandler::class));
        $router->get('/api/datasets', new LazyHandler($container, DatasetsHandler::class));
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
