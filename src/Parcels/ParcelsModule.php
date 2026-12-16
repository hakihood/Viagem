<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Admin\AdminOnly;
use Viagem\Cadastre\CadastreGateway;
use Viagem\Kernel\Container;
use Viagem\Kernel\LazyHandler;
use Viagem\Kernel\Module;
use Viagem\Overlays\ParcelLandUsers;
use Viagem\Overlays\ParcelOverlays;
use Viagem\Valuation\ParcelValuation;

/**
 * Parcel query: the detail of a parcel and search, over the imported RÚIAN data.
 */
final class ParcelsModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->set(
            ParcelDetails::class,
            static fn(Container $c): ParcelDetails => new ParcelDetails($c->get(PDO::class)),
        );
        $container->set(
            ParcelDetailHandler::class,
            static fn(Container $c): ParcelDetailHandler => new ParcelDetailHandler(
                $c->get(ParcelDetails::class),
                $c->get(CadastreGateway::class),
                $c->get(ParcelOverlays::class),
            ),
        );
        $container->set(
            ParcelShapeHandler::class,
            static fn(Container $c): ParcelShapeHandler => new ParcelShapeHandler($c->get(PDO::class)),
        );
        $container->set(
            ParcelLists::class,
            static fn(Container $c): ParcelLists => new ParcelLists(
                $c->get(PDO::class),
                $c->get(ParcelValuation::class),
            ),
        );
        $container->set(
            AdminParcelHandler::class,
            static fn(Container $c): AdminParcelHandler => new AdminParcelHandler(
                $c->get(ParcelValuation::class),
                $c->get(ParcelLandUsers::class),
            ),
        );
        $container->set(
            FarmlandBlocks::class,
            static fn(Container $c): FarmlandBlocks => new FarmlandBlocks($c->get(PDO::class)),
        );
        $container->set(
            BlocksHandler::class,
            static fn(Container $c): BlocksHandler => new BlocksHandler($c->get(FarmlandBlocks::class)),
        );
        $container->set(Search::class, static fn(Container $c): Search => new Search($c->get(PDO::class)));
        $container->set(
            SearchHandler::class,
            static fn(Container $c): SearchHandler => new SearchHandler($c->get(Search::class)),
        );
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->get('/api/parcels/{id:number}', new LazyHandler($container, ParcelDetailHandler::class));
        $router->get('/api/parcels/{id:number}/shape', new LazyHandler($container, ParcelShapeHandler::class));
        $router->get('/api/admin/parcels/{id:number}', new AdminOnly($container, AdminParcelHandler::class));
        $router->get('/api/admin/blocks', new AdminOnly($container, BlocksHandler::class));
        $router->get('/api/search', new LazyHandler($container, SearchHandler::class));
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
