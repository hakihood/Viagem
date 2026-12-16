<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Parcels\ParcelLists;

/**
 * POST /api/admin/selection: the selected parcels with their totals. It takes the ids
 * selected so far and optionally a lasso, whose parcels it adds. It stores nothing, POST only
 * carries the ids, which are too many for a URL.
 */
final readonly class SelectionHandler implements RequestHandlerInterface
{
    public function __construct(
        private SelectedParcels $selected,
        private ParcelLists $lists,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $body = Json::body($request) ?? [];
        $ids = ParcelIds::read($body);
        if ($ids === null) {
            return Json::response(['error' => 'parcels'], 422);
        }

        if (array_key_exists('lasso', $body)) {
            $lasso = Lasso::read($body['lasso']);
            if (!$lasso instanceof Lasso) {
                return Json::response(['error' => 'lasso'], 422);
            }

            $inside = $this->selected->inside($lasso, limit: ParcelIds::MAX + 1);
            $ids = array_values(array_unique([...$ids, ...$inside]));
            if (count($ids) > ParcelIds::MAX) {
                return Json::response(['error' => 'too_many', 'max' => ParcelIds::MAX], 422);
            }
        }

        $parcels = $this->lists->find($ids);

        return Json::response([
            'ids' => array_map(static fn(array $parcel): int => $parcel['id'], $parcels->parcels),
            ...$parcels->totals(),
            'parcels' => $parcels->listed(),
        ]);
    }
}
