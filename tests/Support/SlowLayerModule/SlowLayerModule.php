<?php

declare(strict_types=1);

namespace Viagem\Tests\Support\SlowLayerModule;

use League\Route\Router;
use Override;
use Viagem\Kernel\Container;
use Viagem\Kernel\Module;
use Viagem\Tiles\TileLayer;
use Viagem\Tiles\TileLayers;

/**
 * A module whose only tile layer takes two seconds per tile, longer than the socket timeout of a test.
 */
final class SlowLayerModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->get(TileLayers::class)->add(new TileLayer(
            name: 'slow',
            minZoom: 8,
            maxZoom: 8,
            extent: 'SELECT ST_Extent(geom_3857) FROM parcel',
            attribution: "SELECT 'test'",
            features: 'SELECT 1::bigint AS id, envelope AS geom FROM tile, pg_sleep(2)',
        ));
    }

    #[Override]
    public function routes(Router $router, Container $container): void {}

    #[Override]
    public function commands(Container $container): array
    {
        return [];
    }

    #[Override]
    public function migrationsDirectory(): ?string
    {
        return null;
    }
}
