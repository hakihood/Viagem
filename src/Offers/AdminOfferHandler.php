<?php

declare(strict_types=1);

namespace Viagem\Offers;

use Nyholm\Psr7\Response;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;

/**
 * GET and DELETE /api/admin/offers/{id}: one offer with its parcels, and its deletion on request.
 */
final readonly class AdminOfferHandler implements RequestHandlerInterface
{
    public function __construct(
        private SaleOffers $offers,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $id = RouteAttribute::integer($request, 'id');

        if ($request->getMethod() === 'DELETE') {
            return $this->offers->delete($id) ? new Response(204) : Json::response(['error' => 'not_found'], 404);
        }

        $offer = $this->offers->find($id);

        return $offer === null ? Json::response(['error' => 'not_found'], 404) : Json::response($offer);
    }
}
