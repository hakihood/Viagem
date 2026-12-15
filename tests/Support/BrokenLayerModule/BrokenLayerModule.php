<?php

declare(strict_types=1);

namespace Viagem\Tests\Support\BrokenLayerModule;

use League\Route\Router;
use Override;
use Viagem\Kernel\Container;
use Viagem\Kernel\Module;
use Viagem\Tiles\TileLayer;
use Viagem\Tiles\TileLayers;

/**
 * A module whose only tile layer always fails, to prove a broken build never goes live.
 */
final class BrokenLayerModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->get(TileLayers::class)->add(new TileLayer(
            name: 'broken',
            minZoom: 16,
            maxZoom: 16,
            extent: 'SELECT ST_Extent(geom_3857) FROM parcel',
            attribution: "SELECT 'test'",
            features: 'SELECT 1::bigint AS id, envelope AS geom, z / (z - 16) AS area FROM tile',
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
