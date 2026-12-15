<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Kernel\Application;
use Viagem\Kernel\RegisteredModules;
use Viagem\Tests\Support\BrokenLayerModule\BrokenLayerModule;
use Viagem\Tests\Support\MvtDecoder;
use Viagem\Tests\Support\TestApp;

// The web mercator tile of Valdštejnovo náměstí in Jičín, 15.3507 E 50.4360 N, computed
// by hand with the formula on https://wiki.openstreetmap.org/wiki/Slippy_map_tilenames
const SQUARE_Z16 = [16, 35_562, 22_102];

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

it('serves the imported parcels as brotli compressed vector tiles that never change', function (): void {
    $app = TestApp::bootWithParcels();

    $response = fetch_tile($app, tile_json($app, layer: 'parcels')['tiles'][0], SQUARE_Z16);

    expect($response->getStatusCode())
        ->toBe(200)
        ->and($response->getHeaderLine('Content-Type'))
        ->toBe('application/vnd.mapbox-vector-tile')
        ->and($response->getHeaderLine('Content-Encoding'))
        ->toBe('br')
        ->and($response->getHeaderLine('Vary'))
        ->toBe('Accept-Encoding')
        ->and($response->getHeaderLine('Cache-Control'))
        ->toBe('public, max-age=31536000, immutable');

    $layers = MvtDecoder::decode((string) brotli_uncompress((string) $response->getBody()));
    expect(array_keys($layers))->toBe(['parcels']);

    // st. 11/4 in KÚ Jičín as it stands in the fixture file.
    $parcel = $layers['parcels'][1_753_233_604];
    expect($parcel)->toBe(['land_type' => 13, 'area' => 1, 'number' => 'st. 11/4']);
});

it('puts only public attributes into the tiles', function (): void {
    $app = TestApp::bootWithParcels();

    $response = fetch_tile($app, tile_json($app, layer: 'parcels')['tiles'][0], SQUARE_Z16);
    $parcels = MvtDecoder::decode((string) brotli_uncompress((string) $response->getBody()))['parcels'];

    foreach ($parcels as $parcel) {
        expect(array_keys($parcel))->toBe(['land_type', 'area', 'number']);
    }
});

it('describes the layer as TileJSON around the imported parcels', function (): void {
    $app = TestApp::bootWithParcels();

    $tileJson = tile_json($app, layer: 'parcels');

    expect($tileJson['tiles'][0])
        ->toMatch('#^/api/tiles/[0-9a-f-]{36}/parcels/\{z}/\{x}/\{y}$#')
        ->and($tileJson['minzoom'])
        ->toBe(8)
        ->and($tileJson['maxzoom'])
        ->toBe(16)
        ->and($tileJson['attribution'])
        ->toBe('ČÚZK, 2026');

    // The excerpt reaches from the square in the centre to the fields 2.8 km east of it.
    [$west, $south, $east, $north] = $tileJson['bounds'];
    expect($west)
        ->toBeBetween(15.34, 15.3507)
        ->and($east)
        ->toBeBetween(15.38, 15.40)
        ->and($south)
        ->toBeBetween(50.43, 50.4360)
        ->and($north)
        ->toBeBetween(50.44, 50.45);
});

it('tells browsers that there is nothing to load before the first import', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);

    expect(tile_json($app, layer: 'parcels')['bounds'])->toBe([0, 0, 0, 0]);
});

it('answers a tile without parcels with no content', function (): void {
    $app = TestApp::bootWithParcels();

    $response = fetch_tile($app, tile_json($app, layer: 'parcels')['tiles'][0], [16, 0, 0]);

    expect($response->getStatusCode())->toBe(204);
});

it('repacks the tile with gzip for a browser that does not accept brotli', function (): void {
    $app = TestApp::bootWithParcels();
    $template = tile_json($app, layer: 'parcels')['tiles'][0];

    $response = fetch_tile($app, $template, SQUARE_Z16, ['Accept-Encoding' => 'gzip, deflate']);

    expect($response->getHeaderLine('Content-Encoding'))
        ->toBe('gzip')
        ->and(MvtDecoder::decode((string) gzdecode((string) $response->getBody()))['parcels'])
        ->toHaveKey(1_753_233_604);
});

it('unpacks the tile for a client that accepts no compression', function (): void {
    $app = TestApp::bootWithParcels();
    $template = tile_json($app, layer: 'parcels')['tiles'][0];

    $response = fetch_tile($app, $template, SQUARE_Z16, []);

    expect($response->hasHeader('Content-Encoding'))
        ->toBeFalse()
        ->and(MvtDecoder::decode((string) $response->getBody())['parcels'])
        ->toHaveKey(1_753_233_604);
});

it('replaces the data version with every import and deletes the old tiles', function (): void {
    $app = TestApp::bootWithParcels();
    $first = tile_json($app, layer: 'parcels')['tiles'][0];

    TestApp::importParcels($app);

    $second = tile_json($app, layer: 'parcels')['tiles'][0];
    expect($second)
        ->not
        ->toBe($first)
        ->and(fetch_tile($app, $second, SQUARE_Z16)->getStatusCode())
        ->toBe(200)
        ->and(fetch_tile($app, $first, SQUARE_Z16)->getStatusCode())
        ->toBe(404);
});

it('keeps the old data version live when a build does not complete', function (): void {
    $app = TestApp::bootWithParcels();
    $before = tile_json($app, layer: 'parcels')['tiles'][0];

    // The same app with one more layer, which breaks after the parcels were built.
    $broken = TestApp::boot([...RegisteredModules::load(), new BrokenLayerModule()]);
    $console = new ApplicationTester($broken->console());
    $console->run(['command' => 'tiles:rebuild']);

    expect($console->getStatusCode())
        ->not
        ->toBe(0)
        ->and($console->getDisplay())
        ->toContain('division by zero')
        ->and(tile_json($app, layer: 'parcels')['tiles'][0])
        ->toBe($before)
        ->and(fetch_tile($app, $before, SQUARE_Z16)->getStatusCode())
        ->toBe(200);
});

it('has no layer, tile or version that was not built', function (string $path): void {
    $app = TestApp::bootWithParcels();
    $version = explode('/', tile_json($app, layer: 'parcels')['tiles'][0])[3];

    $response = $app->handle(new ServerRequest('GET', str_replace('VERSION', $version, $path)));

    expect($response->getStatusCode())->toBe(404);
})->with([
    'unknown layer' => '/api/tiles/unknown',
    'unknown version' => '/api/tiles/00000000-0000-0000-0000-000000000000/parcels/16/35562/22102',
    'malformed version' => '/api/tiles/1/parcels/16/35562/22102',
    'column outside the pyramid' => '/api/tiles/VERSION/parcels/16/65536/22102',
    'number too large for the database' => '/api/tiles/VERSION/parcels/16/99999999999999999999/22102',
]);
