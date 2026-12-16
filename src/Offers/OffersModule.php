<?php

declare(strict_types=1);

namespace Viagem\Offers;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Admin\AdminOnly;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Container;
use Viagem\Kernel\LazyHandler;
use Viagem\Kernel\Module;
use Viagem\Valuation\ParcelValuation;

/**
 * Sale offers: nabídky k prodeji from majitelé, their deletion and retention, and
 * their list and detail for the admin.
 */
final class OffersModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->set(
            SaleOffers::class,
            static fn(Container $c): SaleOffers => new SaleOffers($c->get(PDO::class), $c->get(Clock::class)),
        );
        $container->set(
            SubmitOfferHandler::class,
            static fn(Container $c): SubmitOfferHandler => new SubmitOfferHandler(
                $c->get(SaleOffers::class),
                $c->get(SubmissionLimit::class),
            ),
        );
        $container->set(
            SubmissionLimit::class,
            static fn(Container $c): SubmissionLimit => new SubmissionLimit($c->get(PDO::class), $c->get(Clock::class)),
        );
        $container->set(
            AdminOfferListHandler::class,
            static fn(Container $c): AdminOfferListHandler => new AdminOfferListHandler($c->get(SaleOffers::class)),
        );
        $container->set(
            AdminOfferHandler::class,
            static fn(Container $c): AdminOfferHandler => new AdminOfferHandler(
                $c->get(SaleOffers::class),
                $c->get(ParcelValuation::class),
            ),
        );
        $container->set(
            DeleteOfferHandler::class,
            static fn(Container $c): DeleteOfferHandler => new DeleteOfferHandler($c->get(SaleOffers::class)),
        );
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->post('/api/offers', new LazyHandler($container, SubmitOfferHandler::class));
        $router->post('/api/offers/deletion', new LazyHandler($container, DeleteOfferHandler::class));
        $router->get('/api/admin/offers', new AdminOnly($container, AdminOfferListHandler::class));
        $router->get('/api/admin/offers/{id:number}', new AdminOnly($container, AdminOfferHandler::class));
        $router->delete('/api/admin/offers/{id:number}', new AdminOnly($container, AdminOfferHandler::class));
    }

    #[Override]
    public function commands(Container $container): array
    {
        return [new PurgeCommand(
            static fn(): SaleOffers => $container->get(SaleOffers::class),
            static fn(): SubmissionLimit => $container->get(SubmissionLimit::class),
            $container->get(Clock::class),
        )];
    }

    #[Override]
    public function migrationsDirectory(): string
    {
        return __DIR__ . '/migrations';
    }
}
