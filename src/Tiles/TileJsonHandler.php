<?php

declare(strict_types=1);

namespace Viagem\Tiles;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;

/**
 * GET /api/tiles/{layer}: TileJSON of the layer, which MapLibre reads by itself. It is the
 * only place that names the live data version, so it is never cached without asking.
 */
final readonly class TileJsonHandler implements RequestHandlerInterface
{
    /** Stands in before the first import. */
    private const string NO_VERSION = '00000000-0000-0000-0000-000000000000';

    public function __construct(
        private TileLayers $layers,
        private TileStore $store,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $layer = $this->layers->get(RouteAttribute::text($request, 'layer'));
        if (!$layer instanceof TileLayer) {
            return Json::response(['error' => 'not_found'], 404);
        }

        // Without data the bounds are empty, so browsers ask for no tiles at all.
        $live = $this->store->live($layer->name) ?? new LiveLayer(self::NO_VERSION, '', [0, 0, 0, 0]);

        return Json::response([
            'tilejson' => '3.0.0',
            'tiles' => [sprintf('/api/tiles/%s/%s/{z}/{x}/{y}', $live->version, $layer->name)],
            'minzoom' => $layer->minZoom,
            'maxzoom' => $layer->maxZoom,
            'bounds' => $live->bounds,
            'attribution' => $live->attribution,
        ])->withHeader('Cache-Control', 'no-cache');
    }
}
