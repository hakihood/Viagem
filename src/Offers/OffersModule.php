<?php

declare(strict_types=1);

namespace Viagem\Offers;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Container;
use Viagem\Kernel\LazyHandler;
use Viagem\Kernel\Module;

/**
 * Sale offers: nabídky k prodeji from majitelé, their deletion and retention.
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
            DeleteOfferHandler::class,
            static fn(Container $c): DeleteOfferHandler => new DeleteOfferHandler($c->get(SaleOffers::class)),
        );
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->post('/api/offers', new LazyHandler($container, SubmitOfferHandler::class));
        $router->post('/api/offers/deletion', new LazyHandler($container, DeleteOfferHandler::class));
    }

    #[Override]
    public function commands(Container $container): array
    {
        return [new PurgeCommand(static fn(): SaleOffers => $container->get(
            SaleOffers::class,
        ), $container->get(Clock::class))];
    }

    #[Override]
    public function migrationsDirectory(): string
    {
        return __DIR__ . '/migrations';
    }
}
