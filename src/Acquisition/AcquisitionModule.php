<?php

declare(strict_types=1);

namespace Viagem\Acquisition;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Admin\AdminOnly;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Container;
use Viagem\Kernel\Module;

/**
 * Acquisition status: the stav výkupu of each parcel with its history. Admin only (ADR 0004).
 */
final class AcquisitionModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->set(
            AcquisitionStatuses::class,
            static fn(Container $c): AcquisitionStatuses => new AcquisitionStatuses(
                $c->get(PDO::class),
                $c->get(Clock::class),
            ),
        );
        $container->set(
            ParcelAcquisitionHandler::class,
            static fn(Container $c): ParcelAcquisitionHandler => new ParcelAcquisitionHandler($c->get(
                AcquisitionStatuses::class,
            )),
        );
        $container->set(
            AcquisitionMapHandler::class,
            static fn(Container $c): AcquisitionMapHandler => new AcquisitionMapHandler($c->get(
                AcquisitionStatuses::class,
            )),
        );
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $parcel = new AdminOnly($container, ParcelAcquisitionHandler::class);
        $router->get('/api/admin/parcels/{id:number}/acquisition', $parcel);
        $router->put('/api/admin/parcels/{id:number}/acquisition', $parcel);
        $router->get('/api/admin/acquisition', new AdminOnly($container, AcquisitionMapHandler::class));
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
