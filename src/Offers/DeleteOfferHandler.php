<?php

declare(strict_types=1);

namespace Viagem\Offers;

use Nyholm\Psr7\Response;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * POST /api/offers/deletion: the majitel deletes their offer with the private token.
 * The token travels in the body, so it never lands in an access log. A wrong token
 * deletes nothing and is told apart from nothing else.
 */
final readonly class DeleteOfferHandler implements RequestHandlerInterface
{
    public function __construct(
        private SaleOffers $offers,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $token = Json::body($request)['token'] ?? null;

        if (!is_string($token) || !$this->offers->deleteWithToken($token)) {
            return Json::response(['error' => 'not_found'], 404);
        }

        return new Response(204);
    }
}
