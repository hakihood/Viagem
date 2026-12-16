<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;

/**
 * GET /api/admin/campaigns/{id}: a kampaň with its parcels, totals and message.
 */
final readonly class CampaignHandler implements RequestHandlerInterface
{
    public function __construct(
        private Campaigns $campaigns,
        private SelectedParcels $parcels,
        private Clock $clock,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $campaign = $this->campaigns->find(RouteAttribute::integer($request, 'id'));
        if (!$campaign instanceof Campaign) {
            return Json::response(['error' => 'not_found'], 404);
        }

        $parcels = $this->parcels->find($campaign->parcelIds);

        return Json::response([
            'id' => $campaign->id,
            'createdAt' => $campaign->createdAt,
            ...Totals::of($parcels),
            // Parcels the cadastre cancelled since, which the message leaves out
            'cancelled' => count($campaign->parcelIds) - count($parcels),
            'parcels' => Totals::listed($parcels),
            'message' => CampaignMessage::write($parcels, $this->clock->now()),
        ]);
    }
}
