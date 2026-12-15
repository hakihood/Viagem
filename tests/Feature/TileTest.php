<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Kernel\Application;
use Viagem\Kernel\RegisteredModules;
use Viagem\Tests\Support\BrokenLayerModule\BrokenLayerModule;
use Viagem\Tests\Support\MvtDecoder;
use Viagem\Tests\Support\SlowLayerModule\SlowLayerModule;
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

/**
 * @mago-expect lint:no-ini-set the socket timeout is a setting of PHP itself
 */
it('waits for workers that take longer than the socket timeout', function (): void {
    $app = TestApp::boot([...RegisteredModules::load(), new SlowLayerModule()]);
    TestApp::run($app, ['command' => 'migrate']);
    TestApp::importParcels($app);
    ini_set('default_socket_timeout', value: '1');

    try {
        TestApp::run($app, ['command' => 'tiles:rebuild']);
    } finally {
        ini_restore('default_socket_timeout');
    }

    expect(tile_json($app, layer: 'slow')['bounds'])->not->toBe([0, 0, 0, 0]);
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

it('has every parcel in the tiles of every zoom, the whole district view included', function (): void {
    $app = TestApp::bootWithParcels();
    $tileJson = tile_json($app, layer: 'parcels');

    foreach (range($tileJson['minzoom'], $tileJson['maxzoom']) as $z) {
        $ids = [];
        $points = 0;
        foreach (tiles_covering($tileJson['bounds'], $z) as $tile) {
            foreach (decoded_tile($app, $tileJson['tiles'][0], $tile)['parcels'] ?? [] as $parcel) {
                if ($parcel['id'] === null) {
                    // A parcel too small for the grid, once in the tile where it lies.
                    $points++;
                } else {
                    $ids[$parcel['id']] = true;
                }
            }
        }
        // All 289 parcels of the Jičín excerpt, see RuianImportTest.
        expect(count($ids) + $points)->toBe(289, sprintf('zoom %d', $z));
    }
});

it('keeps a parcel too small for the grid as a bare point that carries its druh pozemku', function (): void {
    $app = TestApp::bootWithParcels();
    $tileJson = tile_json($app, layer: 'parcels');

    $points = [];
    foreach (tiles_covering($tileJson['bounds'], z: 9) as $tile) {
        foreach (decoded_tile($app, $tileJson['tiles'][0], $tile)['parcels'] ?? [] as $parcel) {
            if ($parcel['type'] === 'Point') {
                $points[] = $parcel;
            }
        }
    }

    // No style draws such a point, so it needs no id to be clicked or highlighted.
    expect($points)->not->toBeEmpty();
    foreach ($points as $point) {
        expect($point['id'])->toBeNull()->and(array_keys($point['properties']))->toBe(['land_type']);
    }
});

it('rounds the area down to one significant digit until the numbers show', function (): void {
    $app = TestApp::bootWithParcels();
    $template = tile_json($app, layer: 'parcels')['tiles'][0];
    $square = [15.3507, 50.436, 15.3507, 50.436];

    $far = MvtDecoder::decode((string) brotli_uncompress(
        (string) fetch_tile($app, $template, tiles_covering($square, z: 14)[0])->getBody(),
    ))['parcels'];
    $close = MvtDecoder::decode((string) brotli_uncompress(
        (string) fetch_tile($app, $template, tiles_covering($square, z: 15)[0])->getBody(),
    ))['parcels'];

    // Parcel 1393 in KÚ Jičín, 120 m from the square, has 1 116 m² in the fixture file. The
    // filter chips compare the area with bounds of one significant digit, which the rounded
    // area still tells apart exactly.
    expect($far[1_761_771_604]['area'])->toBe(1_000)->and($close[1_761_771_604]['area'])->toBe(1_116);
});

it('leaves parcel numbers out of the tiles until the map is zoomed in close', function (): void {
    $app = TestApp::bootWithParcels();
    $template = tile_json($app, layer: 'parcels')['tiles'][0];

    $far = decoded_tile($app, $template, tiles_covering([15.3507, 50.436, 15.3507, 50.436], z: 14)[0])['parcels'];
    $close = decoded_tile($app, $template, tiles_covering([15.3507, 50.436, 15.3507, 50.436], z: 15)[0])['parcels'];

    expect(array_keys($far[0]['properties']))
        ->toBe(['land_type', 'area'])
        ->and(array_keys($close[0]['properties']))
        ->toBe(['land_type', 'area', 'number']);
});

it('gives every parcel one label point with its number in close tiles', function (): void {
    $app = TestApp::bootWithParcels();
    $tileJson = tile_json($app, layer: 'parcels');

    $labels = [];
    foreach (tiles_covering($tileJson['bounds'], z: 16) as $tile) {
        foreach (decoded_tile($app, $tileJson['tiles'][0], $tile)['parcels'] ?? [] as $feature) {
            if ($feature['type'] === 'Point' && array_key_exists('number', $feature['properties'])) {
                $labels[] = $feature['id'];
            }
        }
    }

    // A parcel cut by tile edges still gets its number once, so it is not repeated on the map.
    expect($labels)->toHaveCount(289)->and(array_unique($labels))->toHaveCount(289);
});

it('keeps every tile under the 200 kB budget', function (string $layer): void {
    $app = TestApp::bootWithParcels();
    $tileJson = tile_json($app, $layer);

    $largest = 0;
    foreach (range($tileJson['minzoom'], $tileJson['maxzoom']) as $z) {
        foreach (tiles_covering($tileJson['bounds'], $z) as $tile) {
            $largest = max($largest, strlen((string) fetch_tile($app, $tileJson['tiles'][0], $tile)->getBody()));
        }
    }

    expect($largest)->toBeGreaterThan(0)->toBeLessThan(200_000);
})->with(['parcels', 'municipalities', 'cadastral_areas']);

it('tells how long the worker took to serve a tile', function (): void {
    $app = TestApp::bootWithParcels();

    $response = fetch_tile($app, tile_json($app, layer: 'parcels')['tiles'][0], SQUARE_Z16);

    expect($response->getHeaderLine('Server-Timing'))->toMatch('/^tile;dur=\d+(\.\d+)?$/');
});

it('draws the obce and katastrální území with their names and extents', function (
    string $layer,
    int $code,
    string $name,
): void {
    $app = TestApp::bootWithParcels();
    $tileJson = tile_json($app, $layer);

    // The whole district view.
    $features = [];
    foreach (tiles_covering($tileJson['bounds'], z: 9) as $tile) {
        array_push($features, ...decoded_tile($app, $tileJson['tiles'][0], $tile)[$layer] ?? []);
    }
    $ours = array_values(array_filter($features, static fn(array $feature): bool => $feature['id'] === $code));
    $area = array_values(array_filter($ours, static fn(array $feature): bool => $feature['type'] === 'Polygon'));
    $label = array_values(array_filter($ours, static fn(array $feature): bool => $feature['type'] === 'Point'));

    expect($label)->toHaveCount(1)->and($label[0]['properties'])->toBe(['name' => $name]);

    // The extent lets a tap zoom to the whole area, also when it spans more tiles.
    expect($area)->not->toBeEmpty();
    /** @var array{west: float, south: float, east: float, north: float} $extent */
    $extent = $area[0]['properties'];
    ['west' => $west, 'south' => $south, 'east' => $east, 'north' => $north] = $extent;
    expect($west)
        ->toBeLessThan(15.3507)
        ->and($east)
        ->toBeGreaterThan(15.3507)
        ->and($south)
        ->toBeLessThan(50.436)
        ->and($north)
        ->toBeGreaterThan(50.436)
        // Both are a few kilometres across, far less than a tenth of a degree.
        ->and($east - $west)
        ->toBeLessThan(0.2)
        ->and($north - $south)
        ->toBeLessThan(0.1);
})->with([
    'obec' => ['municipalities', TestApp::MUNICIPALITY, 'Jičín'],
    'katastrální území' => ['cadastral_areas', 659_541, 'Jičín'],
]);
