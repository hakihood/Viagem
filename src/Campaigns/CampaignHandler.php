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
use Viagem\Parcels\ParcelLists;

/**
 * GET /api/admin/campaigns/{id}: a kampaň with its parcels, totals and message.
 */
final readonly class CampaignHandler implements RequestHandlerInterface
{
    public function __construct(
        private Campaigns $campaigns,
        private ParcelLists $parcels,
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
            ...$parcels->totals(),
            // Parcels the cadastre cancelled since, which the message leaves out
            'cancelled' => $parcels->cancelled,
            'parcels' => $parcels->listed(),
            'message' => CampaignMessage::write($parcels->parcels, $this->clock->now()),
        ]);
    }
}
