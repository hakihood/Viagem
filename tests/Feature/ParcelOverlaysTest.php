<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Viagem\Kernel\Application;
use Viagem\Tests\Support\TestApp;

/**
 * @return array<string, mixed>
 */
function overlay_detail(Application $app, int $id): array
{
    $response = $app->handle(new ServerRequest('GET', '/api/parcels/' . $id));
    expect($response->getStatusCode())->toBe(200);

    /** @var array<string, mixed> */
    return json_body($response);
}

it('lists the díly půdních bloků on a parcel with their kultura and overlap', function (): void {
    $app = TestApp::bootWithParcels();
    TestApp::importOverlays($app);

    // 1725/3 in KÚ Jičín, 238 m², lies on two díly of KÚ Jičín. Kultura and code are from
    // the LPIS attribute table. The two overlaps add up to 234 m², close to the 238 m².
    expect(overlay_detail($app, id: 2_526_538_604)['lpis'])->toBe([
        ['block' => '660-1010 9202/6', 'culture' => 'standardní orná půda', 'area' => 211],
        ['block' => '660-1010 9202/8', 'culture' => 'úhor', 'area' => 23],
    ]);
});

it('leaves out overlaps below 10 m² or below 1 % of the parcel', function (int $id, array $expected): void {
    $app = TestApp::bootWithParcels();
    TestApp::importOverlays($app);

    expect(overlay_detail($app, $id)['lpis'])->toBe($expected);
})->with([
    // 1726/5, 260 m²: 5.5 m² of the úhor 9202/8 is 2 % of the parcel, but below 10 m².
    '1726/5' => [2_526_553_604, [['block' => '660-1010 9202/6', 'culture' => 'standardní orná půda', 'area' => 253]]],
    // 1726/2, 7 121 m²: 16 m² of the úhor 9202/8 is more than 10 m², but only 0.2 % of the parcel.
    '1726/2' => [1_762_046_604, []],
]);

it('never shows the uživatel půdy', function (): void {
    $app = TestApp::bootWithParcels();
    TestApp::importOverlays($app);

    $response = $app->handle(new ServerRequest('GET', '/api/parcels/2526538604'));

    // ID_UZ of both díly on 1725/3 in the LPIS attribute table.
    expect((string) $response->getBody())->not->toContain('93403');
});

it('names the flood zone Q100 a parcel lies in', function (int $id, array $expected): void {
    $app = TestApp::bootWithParcels();
    TestApp::importOverlays($app);

    expect(overlay_detail($app, $id)['floodZones'])->toBe($expected);
})->with([
    // st. 2164 in KÚ Jičín, 542 m², lies wholly in the zone of the Cidlina.
    'st. 2164' => [1_756_132_604, [['stream' => 'Cidlina', 'area' => 542]]],
    // 1185/9, 303 m², touches the zone with less than 10 m².
    '1185/9' => [98_687_497_010, []],
    // 1725/3 lies in the fields far from any stream.
    '1725/3' => [2_526_538_604, []],
]);

it('names the protected areas a parcel lies in', function (int $id, array $expected): void {
    $app = TestApp::bootWithParcels();
    TestApp::importOverlays($app);

    expect(overlay_detail($app, $id)['protectedAreas'])->toBe($expected);
})->with([
    // 1726/2 in KÚ Jičín, 7 121 m², lies wholly in the obora Libosad, a přírodní památka and an EVL.
    '1726/2' => [
        1_762_046_604,
        [
            ['kind' => 'evl', 'category' => 'EVL', 'name' => 'Libosad - obora', 'area' => 7_121],
            ['kind' => 'mzchu', 'category' => 'PP', 'name' => 'Libosad - obora', 'area' => 7_121],
        ],
    ],
    // 1726/1 only touches its boundary.
    '1726/1' => [1_762_045_604, []],
]);
