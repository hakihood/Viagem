<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Viagem\Kernel\Application;
use Viagem\Tests\Support\TestApp;

function parcel_detail(Application $app, int|string $id): ResponseInterface
{
    return $app->handle(new ServerRequest('GET', '/api/parcels/' . $id));
}

it('describes a parcel to the public with the facts from RÚIAN', function (): void {
    $app = TestApp::bootWithParcels();

    $response = parcel_detail($app, id: 1_753_233_604);

    expect($response->getStatusCode())->toBe(200);
    /** @var array<string, mixed> $detail */
    $detail = json_body($response);

    // st. 11/4 in KÚ Jičín as it stands in the fixture file, names from the ČÚZK code lists.
    expect($detail)->toMatchArray([
        'id' => 1_753_233_604,
        'number' => 'st. 11/4',
        'cadastralArea' => ['code' => 659_541, 'name' => 'Jičín'],
        'municipality' => ['code' => 572_659, 'name' => 'Jičín'],
        'area' => 1,
        'landType' => ['code' => 13, 'name' => 'zastavěná plocha a nádvoří'],
        'landUse' => ['code' => 12, 'name' => 'společný dvůr'],
        'protections' => [['code' => 16, 'name' => 'pam. rezervace - budova, pozemek v památkové rezervaci']],
        'bpej' => [],
    ]);
});

it('lists the bonitované díly with the areas published in RÚIAN', function (): void {
    $app = TestApp::bootWithParcels();

    /** @var array<string, mixed> $detail */
    $detail = json_body(parcel_detail($app, id: 1_762_045_604));

    // 1726/1 in KÚ Jičín: the fixture file lists these three parts. We closed the 1 m²
    // rounding gap on the middle one, but the public sees what ČÚZK publishes.
    expect($detail)->toMatchArray([
        'number' => '1726/1',
        'area' => 36_467,
        'landType' => ['code' => 2, 'name' => 'orná půda'],
        'landUse' => null,
        'protections' => [
            ['code' => 19, 'name' => 'ochr.pásmo nem.kult.pam.,pam.zóny,rezervace,nem.nár.kult.pam'],
            ['code' => 27, 'name' => 'zemědělský půdní fond'],
        ],
        'bpej' => [
            ['code' => '30900', 'area' => 2_738],
            ['code' => '31010', 'area' => 33_496],
            ['code' => '36401', 'area' => 232],
        ],
    ]);
});

it('links the parcel to Nahlížení do KN by its RÚIAN id, with the VDP page as fallback', function (): void {
    $app = TestApp::bootWithParcels();

    /** @var array{cadastre: array<string, mixed>} $detail */
    $detail = json_body(parcel_detail($app, id: 1_753_233_604));

    // The URL formats were checked by hand in a browser, see docs/research/overene-zdroje.md.
    expect($detail['cadastre'])->toBe([
        'url' => 'https://nahlizenidokn.cuzk.gov.cz/ZobrazObjekt.aspx?typ=parcela&id=1753233604',
        'fallbackUrl' => 'https://vdp.cuzk.gov.cz/vdp/ruian/parcely/1753233604',
    ]);
});

it('gives the bounds of the parcel so the map can zoom to it', function (): void {
    $app = TestApp::bootWithParcels();

    /** @var array{bounds: list<float>} $detail */
    $detail = json_body(parcel_detail($app, id: 1_753_233_604));

    // A 1 m² parcel on Valdštejnovo náměstí, 15.3507 E 50.4360 N give or take a block.
    [$west, $south, $east, $north] = $detail['bounds'];
    expect($west)
        ->toBeBetween(15.348, 15.353)
        ->and($east)
        ->toBeBetween($west, $west + 0.0001)
        ->and($south)
        ->toBeBetween(50.434, 50.438)
        ->and($north)
        ->toBeBetween($south, $south + 0.0001);
});

it('answers 404 for a parcel we do not have', function (int|string $id): void {
    $app = TestApp::bootWithParcels();

    expect(parcel_detail($app, $id)->getStatusCode())->toBe(404);
})->with([
    'unknown id' => 1,
    'not a number' => 'abc',
    'number too large' => '99999999999999999999',
]);
