<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use League\Route\Router;
use Override;
use Pdo\Pgsql;
use Viagem\Kernel\Container;
use Viagem\Kernel\Environment;
use Viagem\Kernel\Module;
use Viagem\Platform\Datasets;
use Viagem\Tiles\TileLayers;
use Viagem\Tiles\TileStore;

/**
 * Parcels, addresses and boundaries from RÚIAN, the public register of ČÚZK.
 */
final class RuianModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->set(
            VfrSource::class,
            static fn(Container $c): VfrSource => new VfrSource($c->get(Environment::class)->get(
                'RUIAN_SOURCE',
                VfrSource::CUZK,
            )),
        );
        $container->set(
            DistrictCatalogue::class,
            static fn(Container $c): DistrictCatalogue => new DistrictCatalogue($c->get(Environment::class)->get(
                'VDP_SOURCE',
                DistrictCatalogue::VDP,
            )),
        );
        $container->set(
            RuianStore::class,
            static fn(Container $c): RuianStore => new RuianStore($c->get(Pgsql::class)),
        );
        $container->set(
            RuianImporter::class,
            static fn(Container $c): RuianImporter => new RuianImporter(
                $c->get(VfrSource::class),
                $c->get(RuianStore::class),
            ),
        );
        $container->set(AfterImport::class, static fn(): AfterImport => new AfterImport());
        $layers = $container->get(TileLayers::class);
        $layers->add(ParcelTileLayer::create());
        $layers->add(BoundaryTileLayer::municipalities());
        $layers->add(BoundaryTileLayer::cadastralAreas());
    }

    #[Override]
    public function routes(Router $router, Container $container): void {}

    #[Override]
    public function commands(Container $container): array
    {
        return [
            new ImportCommand(
                static fn(): DistrictCatalogue => $container->get(DistrictCatalogue::class),
                static fn(): RuianImporter => $container->get(RuianImporter::class),
                static fn(): Datasets => $container->get(Datasets::class),
                static fn(): TileStore => $container->get(TileStore::class),
                static fn(): AfterImport => $container->get(AfterImport::class),
            ),
        ];
    }

    #[Override]
    public function migrationsDirectory(): string
    {
        return __DIR__ . '/migrations';
    }
}
