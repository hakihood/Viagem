<?php

declare(strict_types=1);

namespace Viagem\Tiles;

use Nyholm\Psr7\Response;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;

/**
 * GET /api/tiles/{version}/{layer}/{z}/{x}/{y}: one vector tile. The version in the URL
 * changes with the data, so browsers and shared caches may keep
 * the tile forever.
 */
final readonly class TileHandler implements RequestHandlerInterface
{
    private const string FOREVER = 'public, max-age=31536000, s-maxage=31536000, immutable';

    public function __construct(
        private TileStore $store,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $started = hrtime(as_number: true);
        $response = $this->tile($request);

        // The time from the request to the response at the worker, for the performance report.
        return $response->withHeader('Server-Timing', sprintf(
            'tile;dur=%.2F',
            (hrtime(as_number: true) - $started) / 1_000_000,
        ));
    }

    private function tile(ServerRequestInterface $request): ResponseInterface
    {
        $tile = TileId::tryFrom(
            RouteAttribute::integer($request, 'z'),
            RouteAttribute::integer($request, 'x'),
            RouteAttribute::integer($request, 'y'),
        );
        $data = $tile instanceof TileId
            ? $this->store->tile(
                RouteAttribute::text($request, 'version'),
                RouteAttribute::text($request, 'layer'),
                $tile,
            )
            : null;
        if ($data === null) {
            return Json::response(['error' => 'not_found'], 404)->withHeader('Cache-Control', 'no-store');
        }
        // An empty tile is a 200 like any other, because CDNs do not keep a 204.
        $headers = [
            'Content-Type' => 'application/vnd.mapbox-vector-tile',
            'Cache-Control' => self::FOREVER,
            'Vary' => 'Accept-Encoding',
        ];
        // Browsers ask for brotli only over HTTPS and on localhost. Others, for example a phone
        // on the local network, get the tile packed again.
        $accepted = $request->getHeaderLine('Accept-Encoding');

        return match (true) {
            $data === '' => new Response(200, $headers),
            str_contains($accepted, 'br') => new Response(200, [...$headers, 'Content-Encoding' => 'br'], $data),
            str_contains($accepted, 'gzip') => new Response(
                200,
                [...$headers, 'Content-Encoding' => 'gzip'],
                (string) gzencode((string) brotli_uncompress($data)),
            ),
            default => new Response(200, $headers, (string) brotli_uncompress($data)),
        };
    }
}
