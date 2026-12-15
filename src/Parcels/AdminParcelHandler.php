<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;
use Viagem\Valuation\ParcelValuation;

/**
 * GET /api/admin/parcels/{id}: what only the admin sees about a parcel (ADR 0004), on top
 * of the public detail: its základní cena podle BPEJ and třída ochrany.
 */
final readonly class AdminParcelHandler implements RequestHandlerInterface
{
    public function __construct(
        private ParcelValuation $valuation,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $valuation = $this->valuation->find(RouteAttribute::integer($request, 'id'));
        if ($valuation === null) {
            return Json::response(['error' => 'not_found'], 404);
        }

        return Json::response(['valuation' => $valuation]);
    }
}
