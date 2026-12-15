<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Viagem\Kernel\Application;
use Viagem\Tests\Support\TestApp;

/*
 * Prices and třídy ochrany below are read by hand from SC_BPEJ and the tables of vyhláška
 * 48/2011 Sb. (see docs/zdroje-dat.md), the bonitované díly from the RÚIAN excerpt.
 */

/**
 * @return array<string, mixed>
 */
function admin_insight(Application $app, int $id): array
{
    $response = admin_request($app, 'GET', '/api/admin/parcels/' . $id, session: demo_admin($app));
    expect($response->getStatusCode())->toBe(200);

    /** @var array<string, mixed> */
    return json_body($response);
}

it('prices a parcel as the sum of its bonitované díly', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    // 1042/16 in KÚ Jičín, ovocný sad of 11 417 m²:
    // 1 948 m² × 17,92 + 4 972 m² × 9,34 + 4 497 m² × 8,35 = 118 896,59 Kč
    expect(admin_insight($app, id: 1_761_072_604)['valuation'])->toBe([
        'basePrice' => 118_896.59,
        'notDeterminable' => null,
        'uncoveredArea' => 0,
        'protectionClasses' => [1, 4],
        'parts' => [
            ['code' => '31000', 'area' => 1_948, 'price' => 17.92, 'protectionClass' => 1, 'value' => 34_908.16],
            ['code' => '32001', 'area' => 4_972, 'price' => 9.34, 'protectionClass' => 4, 'value' => 46_438.48],
            ['code' => '32011', 'area' => 4_497, 'price' => 8.35, 'protectionClass' => 4, 'value' => 37_549.95],
        ],
    ]);
});

it('prices only the covered part of a parcel and shows the uncovered area', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    TestApp::importParcels($app, TestApp::OTHER_MUNICIPALITY);

    // 68/2 in KÚ Veliš, zahrada of 2 094 m², has one bonitovaný díl of 1 751 m²: 1 751 × 14,74
    expect(admin_insight($app, id: 1_923_921_604)['valuation'])->toMatchArray([
        'basePrice' => 25_809.74,
        'notDeterminable' => null,
        'uncoveredArea' => 343,
        'protectionClasses' => [1],
    ]);
});

it('prices the whole area when the díly miss it only by rounding', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    // 1726/1 in KÚ Jičín, orná půda of 36 467 m². RÚIAN gives 31010 33 496 m², 1 m² short.
    // 2 738 × 18,08 + 33 497 × 16,52 + 232 × 6,35 = 604 346,68 Kč
    expect(admin_insight($app, id: 1_762_045_604)['valuation'])->toMatchArray([
        'basePrice' => 604_346.68,
        'uncoveredArea' => 0,
        'protectionClasses' => [1, 2, 4],
    ]);
});

it('says the price cannot be determined from BPEJ', function (int $id, string $reason, array $parts): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    TestApp::importParcels($app, TestApp::OTHER_MUNICIPALITY);

    expect(admin_insight($app, $id)['valuation'])->toMatchArray([
        'basePrice' => null,
        'notDeterminable' => $reason,
        'parts' => $parts,
    ]);
})->with([
    // st. 11/4 in KÚ Jičín is zastavěná plocha a nádvoří, not priced from BPEJ
    'st. 11/4' => [1_753_233_604, 'landType', []],
    // 79/2 in KÚ Veliš is a zahrada of 76 m² without bonitované díly
    '79/2' => [1_923_944_604, 'noBpej', []],
]);

it('shows the valuation to the admin only', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    expect(admin_request($app, 'GET', '/api/admin/parcels/1761072604')->getStatusCode())->toBe(401);

    // The public detail of the same parcel holds no price and no třída ochrany.
    $public = (string) $app->handle(new ServerRequest('GET', '/api/parcels/1761072604'))->getBody();
    expect($public)->not->toContain('118896');
    expect($public)->not->toContain('protectionClass');
    expect($public)->not->toContain('basePrice');
});

it('answers 404 for an unknown parcel', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    $response = admin_request($app, 'GET', '/api/admin/parcels/1', session: demo_admin($app));

    expect($response->getStatusCode())->toBe(404);
});

it('names the uživatel půdy of each díl on a parcel and how much land they farm', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    TestApp::importOverlays($app);

    // 1725/3 in KÚ Jičín lies on two díly of uživatel půdy 93403 (ID_UZ in the LPIS attribute
    // tables). Their 15 díly in the excerpt have a VYMERA of 69,67 ha together.
    expect(admin_insight($app, id: 2_526_538_604)['lpis'])->toBe([
        [
            'block' => '660-1010 9202/6',
            'culture' => 'standardní orná půda',
            'area' => 211,
            'landUser' => 93_403,
            'landUserArea' => 69.67,
        ],
        [
            'block' => '660-1010 9202/8',
            'culture' => 'úhor',
            'area' => 23,
            'landUser' => 93_403,
            'landUserArea' => 69.67,
        ],
    ]);
});
