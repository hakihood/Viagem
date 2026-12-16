<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use Nyholm\Psr7\Response;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Acquisition\AcquisitionStatuses;
use Viagem\Admin\AdminSession;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;
use Viagem\Parcels\ParcelLists;

/**
 * POST /api/admin/campaigns/{id}/contacted and /pdf: the message leaves the app, copied by the
 * browser or as a PDF, so its parcels with no stav výkupu or zájem become osloveno. The PDF is
 * a POST as well, because it changes something.
 */
final readonly class SendMessageHandler implements RequestHandlerInterface
{
    public function __construct(
        private Campaigns $campaigns,
        private ParcelLists $parcels,
        private AcquisitionStatuses $statuses,
        private Clock $clock,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $campaign = $this->campaigns->find(RouteAttribute::integer($request, 'id'));
        if (!$campaign instanceof Campaign) {
            return Json::response(['error' => 'not_found'], 404);
        }

        // The PDF first, so a letter that failed marks nothing.
        $pdf = RouteAttribute::text($request, 'way') === 'pdf'
            ? MessagePdf::render(CampaignMessage::write(
                $this->parcels->find($campaign->parcelIds)->parcels,
                $this->clock->now(),
            ))
            : null;
        $changed = $this->statuses->markContacted($campaign->parcelIds, AdminSession::of($request)->username);

        return (
            $pdf === null
                ? Json::response(['changed' => $changed])
                : new Response(
                    200,
                    [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => sprintf('attachment; filename="kampan-%d.pdf"', $campaign->id),
                    ],
                    $pdf,
                )
        );
    }
}
