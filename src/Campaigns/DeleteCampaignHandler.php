<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use Nyholm\Psr7\Response;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;

/**
 * DELETE /api/admin/campaigns/{id}: the kampaň and the list of its parcels. The parcels
 * themselves stay.
 */
final readonly class DeleteCampaignHandler implements RequestHandlerInterface
{
    public function __construct(
        private Campaigns $campaigns,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return (
            $this->campaigns->delete(RouteAttribute::integer($request, 'id'))
                ? new Response(204)
                : Json::response(['error' => 'not_found'], 404)
        );
    }
}
