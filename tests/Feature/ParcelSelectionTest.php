<?php

declare(strict_types=1);

use Viagem\Tests\Support\TestApp;

/*
 * The admin's selection of parcels: by click, by lasso, its totals and its exports.
 */

/** Drawn around seven fields north of Jičín, as [longitude, latitude]. */
const LASSO = [[15.3885, 50.4440], [15.3895, 50.4440], [15.3895, 50.4473], [15.3885, 50.4473]];

it('adds up the výměra and the základní cena podle BPEJ of clicked parcels', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    $response = admin_post(
        $app,
        '/api/admin/selection',
        [
            // The last one is no parcel we know, for example cancelled meanwhile.
            'parcels' => [FIELD_PARCEL, BUILDING_PARCEL, ORCHARD_PARCEL, 1],
        ],
        demo_admin($app),
    );

    expect($response->getStatusCode())->toBe(200);
    expect(json_body($response))->toBe([
        'ids' => [BUILDING_PARCEL, ORCHARD_PARCEL, FIELD_PARCEL],
        'count' => 3,
        // 1 + 11 417 + 36 467 m²
        'area' => 47_885,
        // 1042/16: 118 896,59 Kč. 1726/1: 2 738 × 18,08 + 33 497 × 16,52 + 232 × 6,35 = 604 346,68 Kč.
        'basePrice' => 723_243.27,
        // st. 11/4 is zastavěná plocha, which BPEJ does not price
        'undetermined' => 1,
        'parcels' => [
            [
                'id' => BUILDING_PARCEL,
                'number' => 'st. 11/4',
                'cadastralArea' => 'Jičín',
                'area' => 1,
                'basePrice' => null,
            ],
            [
                'id' => ORCHARD_PARCEL,
                'number' => '1042/16',
                'cadastralArea' => 'Jičín',
                'area' => 11_417,
                'basePrice' => 118_896.59,
            ],
            [
                'id' => FIELD_PARCEL,
                'number' => '1726/1',
                'cadastralArea' => 'Jičín',
                'area' => 36_467,
                'basePrice' => 604_346.68,
            ],
        ],
    ]);
});

it('adds the parcels inside a lasso to the selection', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    /** @var array{ids: list<int>, count: int, area: int} $selection */
    $selection = json_body(admin_post(
        $app,
        '/api/admin/selection',
        [
            'parcels' => [FIELD_PARCEL, BUILDING_PARCEL],
            'lasso' => LASSO,
        ],
        demo_admin($app),
    ));

    // Found by their definition points in the full okres: 1721/6, 1722/15, 1722/17, 1722/18,
    // 1725/3, 1726/1 and 1726/8. 1726/1 was selected already.
    $ids = $selection['ids'];
    sort($ids);
    expect($ids)->toBe([
        BUILDING_PARCEL,
        1_762_023_604,
        FIELD_PARCEL,
        2_526_534_604,
        2_526_536_604,
        2_526_537_604,
        2_526_538_604,
        2_526_556_604,
    ]);
    expect($selection['count'])->toBe(8);
    // 5 541 + 4 212 + 6 890 + 1 693 + 238 + 36 467 + 1 382 m², and 1 m² of st. 11/4
    expect($selection['area'])->toBe(56_424);
});

it('takes a lasso that crosses itself or encloses nothing', function (array $lasso, int $count): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    $response = admin_post($app, '/api/admin/selection', ['parcels' => [], 'lasso' => $lasso], demo_admin($app));

    expect($response->getStatusCode())->toBe(200);
    expect(json_body($response))->toMatchArray(['count' => $count]);
})->with([
    // 1721/6 and 1726/8 in the west part, 1725/3 in the east part
    'a figure of eight' => [[LASSO[0], LASSO[2], LASSO[1], LASSO[3]], 3],
    'a line' => [[LASSO[0], LASSO[1], LASSO[0]], 0],
]);

it('refuses a selection it cannot read', function (array $body): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    expect(admin_post($app, '/api/admin/selection', $body, demo_admin($app))->getStatusCode())->toBe(422);
})->with([
    'no parcels' => [[]],
    'ids that are no numbers' => [['parcels' => ['1726/1']]],
    'too many parcels' => [['parcels' => range(1, 10_001)]],
    'a lasso of two points' => [['parcels' => [], 'lasso' => [LASSO[0], LASSO[1]]]],
    'a lasso out of Czechia' => [['parcels' => [], 'lasso' => [[0, 0], [1, 0], [1, 1]]]],
    'a lasso of words' => [['parcels' => [], 'lasso' => [['a', 'b'], [1, 0], [1, 1]]]],
]);

it('exports a selection as CSV', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    $admin = demo_admin($app);
    admin_request(
        $app,
        'PUT',
        sprintf('/api/admin/parcels/%d/acquisition', FIELD_PARCEL),
        ['status' => 'negotiating'],
        $admin,
    );

    $response = admin_post($app, '/api/admin/export/csv', ['parcels' => [FIELD_PARCEL, BUILDING_PARCEL]], $admin);

    expect($response->getStatusCode())->toBe(200);
    expect($response->getHeaderLine('Content-Type'))->toBe('text/csv; charset=utf-8');
    expect($response->getHeaderLine('Content-Disposition'))->toContain('parcely.csv');
    $csv = (string) $response->getBody();
    // The byte order mark tells Excel that the file is UTF-8.
    expect($csv)->toStartWith("\u{FEFF}");
    expect(explode("\r\n", substr($csv, offset: 3)))->toBe([
        'id_ruian;parcelni_cislo;kmenove_cislo;poddeleni;katastralni_uzemi;kod_katastralniho_uzemi;obec;vymera_m2;druh_pozemku;zakladni_cena_bpej_kc;stav_vykupu',
        '1753233604;"st. 11/4";11;4;Jičín;659541;Jičín;1;"zastavěná plocha a nádvoří";;',
        '1762045604;1726/1;1726;1;Jičín;659541;Jičín;36467;"orná půda";604347;"jedná se"',
        '',
    ]);
});

it('exports a selection as GeoJSON in WGS 84', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    $response = admin_post(
        $app,
        '/api/admin/export/geojson',
        ['parcels' => [FIELD_PARCEL, BUILDING_PARCEL]],
        demo_admin($app),
    );

    expect($response->getStatusCode())->toBe(200);
    expect($response->getHeaderLine('Content-Type'))->toBe('application/geo+json');
    expect($response->getHeaderLine('Content-Disposition'))->toContain('parcely.geojson');
    /** @var array{type: string, features: list<array{type: string, id: int, geometry: array{type: string, coordinates: list<list<array{float, float}>>}, properties: array<string, mixed>}>} $collection */
    $collection = json_body($response);
    expect($collection['type'])->toBe('FeatureCollection');
    expect(array_column($collection['features'], 'id'))->toBe([BUILDING_PARCEL, FIELD_PARCEL]);
    $field = $collection['features'][1];
    expect($field['type'])->toBe('Feature');
    expect($field['properties'])->toBe([
        'id_ruian' => FIELD_PARCEL,
        'parcelni_cislo' => '1726/1',
        'kmenove_cislo' => 1_726,
        'poddeleni' => 1,
        'katastralni_uzemi' => 'Jičín',
        'kod_katastralniho_uzemi' => 659_541,
        'obec' => 'Jičín',
        'vymera_m2' => 36_467,
        'druh_pozemku' => 'orná půda',
        'zakladni_cena_bpej_kc' => 604_347,
        'stav_vykupu' => null,
    ]);
    expect($field['geometry']['type'])->toBe('Polygon');
    $ring = $field['geometry']['coordinates'][0];
    expect($ring[0])->toBe($ring[count($ring) - 1]);
    expect($ring[0][0])->toBeBetween(15.38, 15.40)->and($ring[0][1])->toBeBetween(50.44, 50.45);
    // RFC 7946 wants the outer ring counterclockwise, so its signed area is positive.
    $signed = 0.0;
    foreach (array_slice($ring, offset: 1) as $index => [$x, $y]) {
        $signed += ($ring[$index][0] * $y) - ($x * $ring[$index][1]);
    }
    expect($signed)->toBeGreaterThan(0);
});

it('keeps the selection and the exports from the public', function (string $path): void {
    $app = TestApp::bootWithParcels();

    expect(admin_request($app, 'POST', $path, ['parcels' => [FIELD_PARCEL]])->getStatusCode())->toBe(401);
})->with(['/api/admin/selection', '/api/admin/export/csv', '/api/admin/export/geojson']);
