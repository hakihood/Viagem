<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Admin\AdminOnly;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Container;
use Viagem\Kernel\Module;
use Viagem\Parcels\ParcelLists;

/**
 * Campaigns: the admin's selection of parcels with its totals and exports, and kampaně with
 * their message. Admin only (ADR 0004).
 */
final class CampaignsModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->set(
            SelectedParcels::class,
            static fn(Container $c): SelectedParcels => new SelectedParcels($c->get(PDO::class)),
        );
        $container->set(
            Campaigns::class,
            static fn(Container $c): Campaigns => new Campaigns($c->get(PDO::class), $c->get(Clock::class)),
        );
        $container->set(
            SelectionHandler::class,
            static fn(Container $c): SelectionHandler => new SelectionHandler(
                $c->get(SelectedParcels::class),
                $c->get(ParcelLists::class),
            ),
        );
        $container->set(
            ExportHandler::class,
            static fn(Container $c): ExportHandler => new ExportHandler(
                new ParcelExport($c->get(ParcelLists::class), $c->get(SelectedParcels::class)),
            ),
        );
        $container->set(
            CampaignsHandler::class,
            static fn(Container $c): CampaignsHandler => new CampaignsHandler($c->get(Campaigns::class)),
        );
        $container->set(
            CampaignHandler::class,
            static fn(Container $c): CampaignHandler => new CampaignHandler(
                $c->get(Campaigns::class),
                $c->get(ParcelLists::class),
                $c->get(Clock::class),
            ),
        );
        $container->set(
            DeleteCampaignHandler::class,
            static fn(Container $c): DeleteCampaignHandler => new DeleteCampaignHandler($c->get(Campaigns::class)),
        );
        $container->set(
            PdfHandler::class,
            static fn(Container $c): PdfHandler => new PdfHandler(
                $c->get(Campaigns::class),
                $c->get(ParcelLists::class),
                $c->get(Clock::class),
            ),
        );
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->post('/api/admin/selection', new AdminOnly($container, SelectionHandler::class));
        $router->post('/api/admin/export/{format:csv|geojson}', new AdminOnly($container, ExportHandler::class));
        $router->get('/api/admin/campaigns', new AdminOnly($container, CampaignsHandler::class));
        $router->post('/api/admin/campaigns', new AdminOnly($container, CampaignsHandler::class));
        $router->get('/api/admin/campaigns/{id:number}', new AdminOnly($container, CampaignHandler::class));
        $router->post('/api/admin/campaigns/{id:number}/pdf', new AdminOnly($container, PdfHandler::class));
        $router->delete('/api/admin/campaigns/{id:number}', new AdminOnly($container, DeleteCampaignHandler::class));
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
