<?php

declare(strict_types=1);

namespace Viagem\Tiles;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Kernel\Container;
use Viagem\Kernel\DatabaseConfig;
use Viagem\Kernel\Environment;
use Viagem\Kernel\LazyHandler;
use Viagem\Kernel\Module;

/**
 * The tile store. Modules registered after this one add their layers to TileLayers in
 * wire() and call TileStore::rebuild() after they change data.
 */
final class TilesModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->set(TileLayers::class, static fn(): TileLayers => new TileLayers());
        $container->set(
            ForkedWorkers::class,
            static fn(Container $c): ForkedWorkers => new ForkedWorkers(
                $c->get(DatabaseConfig::class),
                max(1, (int) $c->get(Environment::class)->get('TILE_WORKERS', (string) shell_exec('nproc'))),
            ),
        );
        $container->set(
            TileStore::class,
            static fn(Container $c): TileStore => new TileStore(
                $c->get(PDO::class),
                $c->get(TileLayers::class),
                $c->get(ForkedWorkers::class),
            ),
        );
        $container->set(
            TileJsonHandler::class,
            static fn(Container $c): TileJsonHandler => new TileJsonHandler(
                $c->get(TileLayers::class),
                $c->get(TileStore::class),
            ),
        );
        $container->set(
            TileHandler::class,
            static fn(Container $c): TileHandler => new TileHandler($c->get(TileStore::class)),
        );
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->get('/api/tiles/{layer}', new LazyHandler($container, TileJsonHandler::class));
        $router->get(
            '/api/tiles/{version:uuid}/{layer}/{z:number}/{x:number}/{y:number}',
            new LazyHandler($container, TileHandler::class),
        );
    }

    #[Override]
    public function commands(Container $container): array
    {
        return [new RebuildCommand(static fn(): TileStore => $container->get(TileStore::class))];
    }

    #[Override]
    public function migrationsDirectory(): string
    {
        return __DIR__ . '/migrations';
    }
}
