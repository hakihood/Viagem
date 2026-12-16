<?php

declare(strict_types=1);

namespace Viagem\Offers;

use Nyholm\Psr7\Response;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;
use Viagem\Valuation\ParcelValuation;

/**
 * GET and DELETE /api/admin/offers/{id}: one offer with its parcels, and its deletion on request.
 */
final readonly class AdminOfferHandler implements RequestHandlerInterface
{
    public function __construct(
        private SaleOffers $offers,
        private ParcelValuation $valuation,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $id = RouteAttribute::integer($request, 'id');

        if ($request->getMethod() === 'DELETE') {
            return $this->offers->delete($id) ? new Response(204) : Json::response(['error' => 'not_found'], 404);
        }

        $offer = $this->offers->find($id);

        return $offer === null ? Json::response(['error' => 'not_found'], 404) : Json::response($this->priced($offer));
    }

    /**
     * The základní cena podle BPEJ of every parcel, for the whole parcel whatever the podíl, and
     * the totals. The price is for the admin only (ADR 0004), and this route is admin only.
     *
     * @param array<string, mixed> $offer
     * @return array<string, mixed>
     */
    private function priced(array $offer): array
    {
        /** @var list<array{id: int, area: int|null, basePrice?: float|null}> $parcels */
        $parcels = $offer['parcels'];
        foreach ($parcels as &$parcel) {
            $parcel['basePrice'] = $this->valuation->find($parcel['id'])['basePrice'] ?? null;
        }
        unset($parcel);

        $prices = array_values(array_filter(
            array_column($parcels, 'basePrice'),
            static fn(?float $price): bool => $price !== null,
        ));

        return [
            ...$offer,
            'parcels' => $parcels,
            'totals' => [
                'count' => count($parcels),
                'area' => array_sum(array_column($parcels, 'area')),
                'basePrice' => $prices === [] ? null : round(array_sum($prices), precision: 2),
                'undetermined' => count($parcels) - count($prices),
            ],
        ];
    }
}
