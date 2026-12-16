<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Viagem\Kernel\Application;
use Viagem\Tests\Support\MvtDecoder;

/**
 * @return array{tiles: list<string>, minzoom: int, maxzoom: int, bounds: list<float>, attribution: string}
 */
function tile_json(Application $app, string $layer): array
{
    $response = $app->handle(new ServerRequest('GET', '/api/tiles/' . $layer));
    expect($response->getStatusCode())->toBe(200);

    /** @var array{tiles: list<string>, minzoom: int, maxzoom: int, bounds: list<float>, attribution: string} */
    return json_body($response);
}

/**
 * @param list<int> $tile
 * @param array<string, string> $headers
 */
function fetch_tile(
    Application $app,
    string $template,
    array $tile,
    array $headers = ['Accept-Encoding' => 'br'],
): ResponseInterface {
    return $app->handle(
        new ServerRequest(
            'GET',
            str_replace(['{z}', '{x}', '{y}'], array_map(strval(...), $tile), $template),
            $headers,
        ),
    );
}

/**
 * The tiles of one zoom that cover the bounds of a TileJSON, with the formula on
 * https://wiki.openstreetmap.org/wiki/Slippy_map_tilenames
 *
 * @param list<float> $bounds west, south, east, north
 * @return list<list<int>>
 */
function tiles_covering(array $bounds, int $z): array
{
    [$west, $south, $east, $north] = $bounds;
    $column = static fn(float $longitude): int => (int) floor((($longitude + 180) / 360) * (2 ** $z));
    $row = static fn(float $latitude): int => (int) floor(
        ((1 - (log(tan(deg2rad($latitude)) + (1 / cos(deg2rad($latitude)))) / M_PI)) / 2) * (2 ** $z),
    );
    $tiles = [];
    foreach (range($column($west), $column($east)) as $x) {
        foreach (range($row($north), $row($south)) as $y) {
            $tiles[] = [$z, $x, $y];
        }
    }

    return $tiles;
}

/**
 * @param list<int> $tile
 * @return array<string, list<array{id: int|null, type: string, properties: array<string, string|int|float>}>>
 */
function decoded_tile(Application $app, string $template, array $tile): array
{
    $response = fetch_tile($app, $template, $tile);
    if ($response->getStatusCode() === 204) {
        return [];
    }

    return MvtDecoder::features((string) brotli_uncompress((string) $response->getBody()));
}
