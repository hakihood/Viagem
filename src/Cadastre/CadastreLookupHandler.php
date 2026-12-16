<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;

/**
 * GET /api/admin/parcels/{id}/cadastre: the list vlastnictví number and the plomby of a
 * parcel from the cadastre REST API, and the links to the cadastre for when there are none.
 */
final readonly class CadastreLookupHandler implements RequestHandlerInterface
{
    public function __construct(
        private CadastreParcels $parcels,
        private CadastreGateway $cadastre,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $parcel = $this->parcels->find(RouteAttribute::integer($request, 'id'));
        if (!$parcel instanceof ParcelIdentity) {
            return Json::response(['error' => 'not_found'], 404);
        }

        $lookup = $this->cadastre->lookup($parcel);
        $links = $this->cadastre->links($parcel->id);

        return Json::response([
            'status' => $lookup->status->value,
            'ownershipSheet' => $lookup->ownershipSheet,
            'plombs' => $lookup->plombs,
            'callsMade' => $lookup->calls->made,
            'callLimit' => $lookup->calls->limit,
            'callsAsOf' => $lookup->calls->madeAt,
            'dataAsOf' => $lookup->dataAsOf,
            'url' => $links->url,
            'fallbackUrl' => $links->fallbackUrl,
        ]);
    }
}
