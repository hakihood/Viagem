<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Viagem\Kernel\Application;
use Viagem\Tests\Support\MvtDecoder;
use Viagem\Tests\Support\TestApp;

it('imports the díly půdních bloků of the okres from the LPIS export', function (): void {
    $app = TestApp::bootWithParcels();

    $output = TestApp::importOverlays($app);

    // Counted in the attribute tables of the eight katastrální území in the fixture.
    expect($output)->toContain('LPIS: 317 díly půdních bloků, data as of 2026-12-12');
});

it('records how fresh every overlay is', function (): void {
    $app = TestApp::bootWithParcels();
    TestApp::importOverlays($app);

    /** @var array<string, array{date: string}> $datasets */
    $datasets = json_body($app->handle(new ServerRequest('GET', '/api/datasets')));

    // LPIS from the name of the export, Q100 the revision date in its metadata file.
    expect($datasets['lpis'])->toBe(['date' => '2026-12-12'])->and($datasets['q100'])->toBe(['date' => '2025-08-31']);
});

/**
 * @param list<int> $tile z, x, y
 * @return array<int, array<string, string|int|float>> the features of the layer by id
 */
function overlay_tile(Application $app, string $layer, array $tile): array
{
    /** @var array{tiles: list<string>} $tileJson */
    $tileJson = json_body($app->handle(new ServerRequest('GET', '/api/tiles/' . $layer)));
    $url = str_replace(['{z}', '{x}', '{y}'], array_map(strval(...), $tile), $tileJson['tiles'][0]);
    $response = $app->handle(new ServerRequest('GET', $url, ['Accept-Encoding' => 'br']));
    expect($response->getStatusCode())->toBe(200);

    return MvtDecoder::decode((string) brotli_uncompress((string) $response->getBody()))[$layer];
}

// The web mercator tile of the fields 2.8 km east of the square in Jičín, around the
// parcel 1725/3 at 15.3895 E 50.4462 N, computed with the formula on
// https://wiki.openstreetmap.org/wiki/Slippy_map_tilenames
const FIELDS_Z16 = [16, 35_569, 22_099];

it('serves the díly as tiles with the kultura and without the uživatel půdy', function (): void {
    $app = TestApp::bootWithParcels();
    TestApp::importOverlays($app);

    $blocks = overlay_tile($app, 'lpis', FIELDS_Z16);

    // ID_DPB 14328408 in the attribute table of KÚ Jičín: CTVEREC 660-1010, ZKOD_DPB 9202/6,
    // KULTURA 2 "standardní orná půda", ID_UZ 93403.
    expect($blocks[14_328_408])->toBe(['culture' => 2, 'block' => '660-1010 9202/6']);
    foreach ($blocks as $block) {
        expect(array_keys($block))->toBe(['culture', 'block']);
    }
});

it('draws every díl at every zoom, even one smaller than the grid of the tile', function (): void {
    $app = TestApp::bootWithParcels();
    TestApp::importOverlays($app);
    $tileJson = tile_json($app, layer: 'lpis');

    foreach (range($tileJson['minzoom'], $tileJson['maxzoom']) as $z) {
        $drawn = [];
        foreach (tiles_covering($tileJson['bounds'], $z) as $tile) {
            foreach (decoded_tile($app, $tileJson['tiles'][0], $tile)['lpis'] ?? [] as $block) {
                expect($block['type'])->toBe('Polygon');
                $drawn[] = $block['id'];
            }
        }
        // All 317 díly of the fixture, see the import test above.
        expect(array_unique($drawn))->toHaveCount(317, sprintf('zoom %d', $z));
    }
});

it('credits LPIS with the day of the export', function (): void {
    $app = TestApp::bootWithParcels();
    TestApp::importOverlays($app);

    /** @var array{attribution: string} $tileJson */
    $tileJson = json_body($app->handle(new ServerRequest('GET', '/api/tiles/lpis')));

    expect($tileJson['attribution'])->toBe('LPIS, Ministerstvo zemědělství ČR, stav k 12. 12. 2026');
});

it('serves the flood zones Q100 as tiles named by their stream', function (): void {
    // Repeat this test against the national file to check the app's memory budget:
    // docker compose run --rm -e TEST_Q100_SOURCE=/app/data/HEIS tools php -d memory_limit=128M vendor/bin/pest --filter=Q100
    $source = getenv('TEST_Q100_SOURCE');
    $app = TestApp::bootWithParcels(environment: $source === false ? [] : ['Q100_SOURCE' => $source]);
    TestApp::importOverlays($app);

    // The tile of st. 2164 in KÚ Jičín, 15.3487 E 50.4444 N, by the Cidlina north of the square.
    $zones = overlay_tile($app, 'flood_zones', [16, 35_562, 22_099]);

    expect($zones)->not->toBeEmpty();
    foreach ($zones as $zone) {
        // NAZ_TOK of the only polygon in the fixture.
        expect($zone)->toBe(['stream' => 'Cidlina']);
    }
});

it('serves the protected areas as tiles with their category and name', function (): void {
    $app = TestApp::bootWithParcels();
    TestApp::importOverlays($app);

    // The tile of 1726/2 in KÚ Jičín, 15.3910 E 50.4425 N, in the obora Libosad.
    $areas = overlay_tile($app, 'protected_areas', [16, 35_569, 22_100]);

    // KAT and NAZEV in the recorded WFS responses: the site is both a přírodní památka and an EVL.
    expect(array_values($areas))->toEqualCanonicalizing([
        ['category' => 'PP', 'name' => 'Libosad - obora'],
        ['category' => 'EVL', 'name' => 'Libosad - obora'],
    ]);
});

it('keeps only the protected areas that reach into the imported obce', function (): void {
    $app = TestApp::bootWithParcels();

    $output = TestApp::importOverlays($app);

    // The recorded responses hold three areas. PP Ostruženské rybníky lies outside obec Jičín.
    expect($output)->toContain('Protected areas: 2');
});
