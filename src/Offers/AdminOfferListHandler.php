<?php

declare(strict_types=1);

namespace Viagem\Offers;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * GET /api/admin/offers: the admin dashboard, newest offer first.
 */
final readonly class AdminOfferListHandler implements RequestHandlerInterface
{
    public function __construct(
        private SaleOffers $offers,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return Json::response(['offers' => $this->offers->list()]);
    }
}
