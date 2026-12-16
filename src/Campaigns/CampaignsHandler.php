<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * GET and POST /api/admin/campaigns: the list of kampaně, and a new one from selected parcels.
 */
final readonly class CampaignsHandler implements RequestHandlerInterface
{
    public function __construct(
        private Campaigns $campaigns,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() !== 'POST') {
            return Json::response(['campaigns' => $this->campaigns->list()]);
        }

        $ids = ParcelIds::read(Json::body($request) ?? []);
        $id = $ids === null ? null : $this->campaigns->create($ids);

        return $id === null ? Json::response(['error' => 'parcels'], 422) : Json::response(['id' => $id], 201);
    }
}
