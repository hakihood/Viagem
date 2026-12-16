<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Kernel\Container;
use Viagem\Kernel\Environment;
use Viagem\Kernel\Module;
use Viagem\Platform\Datasets;
use Viagem\Ruian\ParcelListeners;

/**
 * The basemap under the parcels and the terrain of the 3D views: extracts of the Protomaps
 * basemap and of Mapterhorn for the imported okres, kept as files that the web server hands
 * out with range requests, so the map needs no outside service. Every import and sync from
 * RÚIAN that rebuilds the tiles cuts them again when the territory changed.
 */
final class BasemapModule implements Module
{
    /** The web server serves this directory under /data, see docker/Caddyfile. */
    private const string DIRECTORY = '/app/data';

    #[Override]
    public function wire(Container $container): void
    {
        $container->set(
            ExtractBounds::class,
            static fn(Container $c): ExtractBounds => new ExtractBounds(static fn(): PDO => $c->get(PDO::class)),
        );
        $container->set(BasemapExtract::class, static function (Container $c): BasemapExtract {
            $environment = $c->get(Environment::class);
            $source = $environment->get('BASEMAP_SOURCE', '');

            return new BasemapExtract(
                $c->get(ExtractBounds::class),
                static fn(): Datasets => $c->get(Datasets::class),
                $environment->get('MAP_DATA_DIRECTORY', self::DIRECTORY),
                $source === '' ? null : $source,
            );
        });
        $container->set(TerrainExtract::class, static function (Container $c): TerrainExtract {
            $environment = $c->get(Environment::class);

            return new TerrainExtract(
                $c->get(ExtractBounds::class),
                static fn(): Datasets => $c->get(Datasets::class),
                $environment->get('MAP_DATA_DIRECTORY', self::DIRECTORY),
                new MapterhornArchives($environment->get('TERRAIN_SOURCE', MapterhornArchives::DOWNLOADS)),
            );
        });
        $listeners = $container->get(ParcelListeners::class);
        $listeners->afterPublishing('basemap:extract', static fn(): ?string => $container->get(
            BasemapExtract::class,
        )->refresh());
        $listeners->afterPublishing('terrain:extract', static fn(): ?string => $container->get(
            TerrainExtract::class,
        )->refresh());
    }

    #[Override]
    public function routes(Router $router, Container $container): void {}

    #[Override]
    public function commands(Container $container): array
    {
        return [
            new ExtractCommand(static fn(): BasemapExtract => $container->get(BasemapExtract::class)),
            new ExtractTerrainCommand(static fn(): TerrainExtract => $container->get(TerrainExtract::class)),
        ];
    }

    #[Override]
    public function migrationsDirectory(): ?string
    {
        return null;
    }
}
