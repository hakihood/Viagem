<?php

declare(strict_types=1);

namespace Viagem\Valuation;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Admin\AdminOnly;
use Viagem\Kernel\Container;
use Viagem\Kernel\Module;

/**
 * BPEJ valuation: the základní cena podle BPEJ and the třída ochrany of a parcel, from
 * the code lists SC_BPEJ and vyhláška 48/2011 Sb. Admin only (ADR 0004).
 */
final class ValuationModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->set(
            ParcelValuation::class,
            static fn(Container $c): ParcelValuation => new ParcelValuation($c->get(PDO::class)),
        );
        $container->set(
            ParcelAttributes::class,
            static fn(Container $c): ParcelAttributes => new ParcelAttributes(
                $c->get(PDO::class),
                $c->get(ParcelValuation::class),
            ),
        );
        $container->set(
            AttributesHandler::class,
            static fn(Container $c): AttributesHandler => new AttributesHandler($c->get(ParcelAttributes::class)),
        );
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->get('/api/admin/parcels/attributes', new AdminOnly($container, AttributesHandler::class));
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
