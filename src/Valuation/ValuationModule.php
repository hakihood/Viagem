<?php

declare(strict_types=1);

namespace Viagem\Valuation;

use League\Route\Router;
use Override;
use PDO;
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
    }

    #[Override]
    public function routes(Router $router, Container $container): void {}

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
