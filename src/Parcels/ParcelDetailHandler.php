<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Cadastre\CadastreGateway;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;
use Viagem\Overlays\ParcelOverlays;

/**
 * GET /api/parcels/{id}: one parcel by its RÚIAN id. What the response holds depends on
 * who asks (ADR 0004). The public gets open data, what the overlays say about the parcel
 * and a link to the cadastre.
 */
final readonly class ParcelDetailHandler implements RequestHandlerInterface
{
    public function __construct(
        private ParcelDetails $details,
        private CadastreGateway $cadastre,
        private ParcelOverlays $overlays,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $id = RouteAttribute::integer($request, 'id');
        $facts = $this->details->find($id);
        if ($facts === null) {
            return Json::response(['error' => 'not_found'], 404);
        }

        $links = $this->cadastre->links($id);

        return Json::response(match (Audience::of($request)) {
            Audience::Public => [
                ...$facts,
                ...$this->overlays->find($id),
                'cadastre' => ['url' => $links->url, 'fallbackUrl' => $links->fallbackUrl],
            ],
        });
    }
}
