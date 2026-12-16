<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use League\Route\Router;
use Override;
use Pdo\Pgsql;
use Viagem\Kernel\Clock;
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
    /**
     * The dataset that holds the day of the data the live parcel tiles were built from. A
     * sync whose data day is a later one finds the tiles behind, for example after a failed build.
     */
    public const string TILES_DATASET = 'ruian-tiles';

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
        $container->set(
            DistrictImport::class,
            static fn(Container $c): DistrictImport => new DistrictImport(
                $c->get(DistrictCatalogue::class),
                $c->get(RuianImporter::class),
                $c->get(Datasets::class),
            ),
        );
        $container->set(
            ChangeSync::class,
            static fn(Container $c): ChangeSync => new ChangeSync(
                $c->get(VfrSource::class),
                $c->get(RuianStore::class),
                $c->get(DistrictImport::class),
                $c->get(Datasets::class),
                $c->get(Clock::class),
            ),
        );
        $container->set(ParcelListeners::class, static fn(): ParcelListeners => new ParcelListeners());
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
        $district = $container->get(Environment::class)->get(
            'RUIAN_DISTRICT',
            (string) DistrictCatalogue::DEFAULT_DISTRICT,
        );

        return [
            new ImportCommand(
                static fn(): DistrictImport => $container->get(DistrictImport::class),
                static fn(): RuianStore => $container->get(RuianStore::class),
                static fn(): ParcelListeners => $container->get(ParcelListeners::class),
                static fn(): TileStore => $container->get(TileStore::class),
                static fn(): AfterImport => $container->get(AfterImport::class),
                static fn(): Datasets => $container->get(Datasets::class),
                $district,
            ),
            new SyncCommand(
                static fn(): ChangeSync => $container->get(ChangeSync::class),
                static fn(): RuianStore => $container->get(RuianStore::class),
                static fn(): ParcelListeners => $container->get(ParcelListeners::class),
                static fn(): TileStore => $container->get(TileStore::class),
                static fn(): Datasets => $container->get(Datasets::class),
                $district,
            ),
        ];
    }

    #[Override]
    public function migrationsDirectory(): string
    {
        return __DIR__ . '/migrations';
    }
}
