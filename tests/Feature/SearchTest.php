<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Viagem\Kernel\Application;
use Viagem\Tests\Support\TestApp;

/**
 * @return list<array{type: string, label: string, context: string, parcelId: int|null, bounds: list<float>}>
 */
function search(Application $app, string $query): array
{
    $response = $app->handle(new ServerRequest('GET', '/api/search?q=' . rawurlencode($query)));
    expect($response->getStatusCode())->toBe(200);

    /** @var array{results: list<array{type: string, label: string, context: string, parcelId: int|null, bounds: list<float>}>} $body */
    $body = json_body($response);

    return $body['results'];
}

/**
 * @param list<array{type: string, label: string, context: string, parcelId: int|null, bounds: list<float>}> $results
 * @return list<string>
 */
function labels(array $results): array
{
    return array_map(static fn(array $result): string => $result['label'] . ' | ' . $result['context'], $results);
}

it('finds a parcel by its parcelní číslo within a katastrální území', function (): void {
    $app = TestApp::bootWithParcels();

    $results = search($app, query: 'Jičín st. 11/4');

    expect($results[0])->toMatchArray([
        'type' => 'parcel',
        'label' => 'st. 11/4',
        'context' => 'k. ú. Jičín',
        'parcelId' => 1_753_233_604,
    ]);
});

it('suggests parcels while the number is still being typed', function (): void {
    $app = TestApp::bootWithParcels();

    // The building parcels numbered 11 in KÚ Jičín, all the fixture file has.
    expect(labels(search($app, query: 'jicin st. 11/')))->toBe([
        'st. 11/1 | k. ú. Jičín',
        'st. 11/2 | k. ú. Jičín',
        'st. 11/4 | k. ú. Jičín',
    ]);
});

it('finds an obec with its bounds, also without diacritics', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);
    TestApp::importParcels($app, TestApp::MUNICIPALITY, TestApp::OTHER_MUNICIPALITY);

    $results = search($app, query: 'velis');

    // Its addresses follow, they also contain the name.
    expect($results[0])->toMatchArray([
        'type' => 'municipality',
        'label' => 'Veliš',
        'context' => 'obec',
        'parcelId' => null,
    ]);
    // Veliš lies about 9 km west of Jičín, see https://vdp.cuzk.gov.cz/vdp/ruian/obce/573728
    [$west, $south, $east, $north] = $results[0]['bounds'];
    expect($west)
        ->toBeLessThan($east)
        ->and($south)
        ->toBeLessThan($north)
        ->and($east)
        ->toBeBetween(15.2, 15.34)
        ->and($north)
        ->toBeBetween(50.4, 50.5);
});

it('finds an address and the parcel under it', function (): void {
    $app = TestApp::bootWithParcels();

    $results = search($app, query: 'Valdštejnovo náměstí 1');

    // Address point 17522862 in the fixture file: Valdštejnovo náměstí, house number 1.
    expect($results[0])
        ->toMatchArray([
            'type' => 'address',
            'label' => 'Valdštejnovo náměstí 1',
            'context' => 'Jičín',
        ])
        ->and($results[0]['parcelId'])
        ->toBeInt();

    /** @var array{number: string, landType: array{code: int}} $parcel */
    $parcel = json_body($app->handle(new ServerRequest('GET', '/api/parcels/' . $results[0]['parcelId'])));
    // The house stands on a building parcel.
    expect($parcel['number'])->toStartWith('st. ')->and($parcel['landType']['code'])->toBe(13);
});

it('finds an address typed without diacritics and in any order', function (): void {
    $app = TestApp::bootWithParcels();

    expect(labels(search($app, query: 'jicin valdstejnovo 38'))[0])->toBe('Valdštejnovo náměstí 38 | Jičín');
});

it('answers an empty or unknown query with no results', function (string $query): void {
    $app = TestApp::bootWithParcels();

    expect(search($app, $query))->toBe([]);
})->with([
    'empty' => '',
    'blank' => '   ',
    'unknown' => 'Kocourkov',
    'unknown katastrální území' => 'Kocourkov 11/4',
    'invalid UTF-8' => "Ji\xE8\xEDn",
]);
