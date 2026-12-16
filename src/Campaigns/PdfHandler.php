<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use Nyholm\Psr7\Response;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;
use Viagem\Parcels\ParcelLists;

/**
 * POST /api/admin/campaigns/{id}/pdf: the message of a kampaň as a PDF. A POST because the
 * letter carries the date of the day it was made.
 */
final readonly class PdfHandler implements RequestHandlerInterface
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

        $pdf = MessagePdf::render(CampaignMessage::write(
            $this->parcels->find($campaign->parcelIds)->parcels,
            $this->clock->now(),
        ));

        return new Response(
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('attachment; filename="kampan-%d.pdf"', $campaign->id),
            ],
            $pdf,
        );
    }
}
