<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Container;
use Viagem\Kernel\Environment;
use Viagem\Kernel\Module;
use Viagem\Platform\Datasets;
use Viagem\Ruian\ParcelListeners;
use Viagem\Ruian\ParcelPublishing;
use Viagem\Tiles\TileStore;

/**
 * Context layers over the parcels: díly půdních bloků from LPIS, flood zones Q100 from
 * HEIS VÚV and protected areas from AOPK ČR.
 */
final class OverlaysModule implements Module
{
    public const string LPIS = 'https://mze.gov.cz/public/app/eagriapp/lpisdata';

    public const string Q100 = 'https://heis.vuv.cz/data/webmap/datovesady/isvs/ZaplavUzemi';

    #[Override]
    public function wire(Container $container): void
    {
        $container->set(
            ImportedArea::class,
            static fn(Container $c): ImportedArea => new ImportedArea($c->get(PDO::class)),
        );
        $container->set(
            LpisImporter::class,
            static fn(Container $c): LpisImporter => new LpisImporter(
                $c->get(PDO::class),
                new SourceFile($c->get(Environment::class)->get('LPIS_SOURCE', self::LPIS)),
                $c->get(ImportedArea::class),
            ),
        );
        $container->set(
            FloodZoneImporter::class,
            static fn(Container $c): FloodZoneImporter => new FloodZoneImporter(
                $c->get(PDO::class),
                new SourceFile($c->get(Environment::class)->get('Q100_SOURCE', self::Q100)),
                $c->get(ImportedArea::class),
            ),
        );
        $container->set(
            ProtectedAreaImporter::class,
            static fn(Container $c): ProtectedAreaImporter => new ProtectedAreaImporter(
                $c->get(PDO::class),
                new ProtectedAreaSource($c->get(Environment::class)->get(
                    'PROTECTED_AREAS_SOURCE',
                    ProtectedAreaSource::AOPK,
                )),
                $c->get(ImportedArea::class),
            ),
        );
        $container->set(
            ParcelOverlays::class,
            static fn(Container $c): ParcelOverlays => new ParcelOverlays($c->get(PDO::class)),
        );
        $container->set(LpisLinks::class, static fn(Container $c): LpisLinks => new LpisLinks($c->get(PDO::class)));
        $container->get(ParcelListeners::class)->derive(static function () use ($container): void {
            $container->get(LpisLinks::class)->recompute();
        });
        $container->set(
            ParcelLandUsers::class,
            static fn(Container $c): ParcelLandUsers => new ParcelLandUsers($c->get(PDO::class)),
        );
        $container->get(\Viagem\Tiles\TileLayers::class)->add(TileLayers::lpis());
        $container->get(\Viagem\Tiles\TileLayers::class)->add(TileLayers::floodZones());
        $container->get(\Viagem\Tiles\TileLayers::class)->add(TileLayers::protectedAreas());
    }

    #[Override]
    public function routes(Router $router, Container $container): void {}

    #[Override]
    public function commands(Container $container): array
    {
        return [
            new ImportCommand(
                static fn(): Importers => new Importers(
                    $container->get(LpisImporter::class),
                    $container->get(FloodZoneImporter::class),
                    $container->get(ProtectedAreaImporter::class),
                ),
                static fn(): Datasets => $container->get(Datasets::class),
                static fn(): TileStore => $container->get(TileStore::class),
                static fn(): ParcelPublishing => $container->get(ParcelPublishing::class),
                $container->get(Clock::class),
            ),
        ];
    }

    #[Override]
    public function migrationsDirectory(): string
    {
        return __DIR__ . '/migrations';
    }
}
