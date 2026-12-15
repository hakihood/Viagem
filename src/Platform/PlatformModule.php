<?php

declare(strict_types=1);

namespace Viagem\Platform;

use League\Route\Router;
use Override;
use Viagem\Kernel\Container;
use Viagem\Kernel\DatabaseConfig;
use Viagem\Kernel\LazyHandler;
use Viagem\Kernel\Module;

/**
 * Cross cutting basics every other module relies on: the health check.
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
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->get('/api/health', new LazyHandler($container, HealthHandler::class));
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
