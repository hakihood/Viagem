<?php

declare(strict_types=1);

namespace Viagem\Landing;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Kernel\Container;
use Viagem\Kernel\Environment;
use Viagem\Kernel\Module;
use Viagem\Ruian\ParcelListeners;

/**
 * What the landing page shows: the mosaic of parcels, drawn again after every import and sync
 * and kept as files that the web server hands out.
 */
final class LandingModule implements Module
{
    /** The web server serves this directory under /data, see docker/Caddyfile. */
    private const string DIRECTORY = '/app/data';

    #[Override]
    public function wire(Container $container): void
    {
        $container->set(
            ParcelMosaic::class,
            static fn(Container $c): ParcelMosaic => new ParcelMosaic(
                $c->get(PDO::class),
                $c->get(Environment::class)->get('MAP_DATA_DIRECTORY', self::DIRECTORY),
            ),
        );
        $container->get(ParcelListeners::class)->derive(static function () use ($container): void {
            $container->get(ParcelMosaic::class)->draw();
        });
    }

    #[Override]
    public function routes(Router $router, Container $container): void {}

    #[Override]
    public function commands(Container $container): array
    {
        return [new MosaicCommand(static fn(): ParcelMosaic => $container->get(ParcelMosaic::class))];
    }

    #[Override]
    public function migrationsDirectory(): ?string
    {
        return null;
    }
}
