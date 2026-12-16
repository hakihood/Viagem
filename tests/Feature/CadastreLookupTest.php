<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Viagem\Kernel\Application;
use Viagem\Kernel\Clock;
use Viagem\Tests\Support\CadastreStub;
use Viagem\Tests\Support\FrozenClock;
use Viagem\Tests\Support\TestApp;

/*
 * The cadastre lookup of a parcel for the admin (ADR 0002 and 0004). The REST API is played
 * by CadastreStub with responses recorded from the real API on 2026-12-15
 * (tests/Fixtures/cadastre/record.php), or with a bare status code and no body.
 */

const STUB_HEADER_VALUE = 'key-of-the-test-0f3a9c';

/** st. 11/4 in KÚ Jičín. */
const LOOKUP_PARCEL = 1_753_233_604;

/** 1042/16 in KÚ Jičín, a pozemková parcela with a subdivision. */
const LOOKUP_LAND_PARCEL = 1_761_072_604;

/**
 * @return array<string, mixed>
 */
function cadastre_lookup(Application $app, int $id = LOOKUP_PARCEL): array
{
    $response = admin_request($app, 'GET', sprintf('/api/admin/parcels/%d/cadastre', $id), session: demo_admin($app));
    expect($response->getStatusCode())->toBe(200);
    expect((string) $response->getBody())->not->toContain(STUB_HEADER_VALUE);

    /** @var array<string, mixed> */
    return json_body($response);
}

function app_with_cadastre(CadastreStub $stub, string $timeout = '5', ?Clock $clock = null): Application
{
    return TestApp::bootWithParcels($clock, [
        'APP_DEMO' => '1',
        'CADASTRE_API_KEY' => STUB_HEADER_VALUE,
        'CADASTRE_API_URL' => $stub->url,
        'CADASTRE_API_TIMEOUT' => $timeout,
    ]);
}

beforeEach(function (): void {
    CadastreStub::start();
});

afterEach(function (): void {
    CadastreStub::current()->stop();
});

it('gives only links to the cadastre without an API key', function (string $key): void {
    $app = TestApp::bootWithParcels(environment: [
        'APP_DEMO' => '1',
        'CADASTRE_API_KEY' => $key,
        'CADASTRE_API_URL' => CadastreStub::current()->url,
    ]);

    expect(cadastre_lookup($app))->toBe([
        'status' => 'notConfigured',
        'ownershipSheet' => null,
        'plombs' => [],
        'callsMade' => null,
        'callLimit' => null,
        'callsAsOf' => null,
        'dataAsOf' => null,
        'url' => 'https://nahlizenidokn.cuzk.gov.cz/ZobrazObjekt.aspx?typ=parcela&id=1753233604',
        'fallbackUrl' => 'https://vdp.cuzk.gov.cz/vdp/ruian/parcely/1753233604',
    ]);
    expect(CadastreStub::current()->requests())->toBe([]);
})->with([
    'empty' => [''],
    // The placeholder in .env until a real key is filled in
    'placeholder' => ['SEM_VLOZTE_KLIC'],
]);

it('sends the API key to the cadastre only, and tells when the key is refused', function (): void {
    CadastreStub::current()->replay('/api/v1/Parcely/1753233604', 'parcel-unauthorized.http');
    $app = app_with_cadastre(CadastreStub::current());

    expect(cadastre_lookup($app))->toMatchArray([
        'status' => 'keyRejected',
        'ownershipSheet' => null,
        'url' => 'https://nahlizenidokn.cuzk.gov.cz/ZobrazObjekt.aspx?typ=parcela&id=1753233604',
    ]);
    expect(CadastreStub::current()->requests())->toBe([
        ['path' => '/api/v1/Parcely/1753233604', 'query' => [], 'apiKey' => STUB_HEADER_VALUE],
    ]);
});

it('tells when the API is over its daily limit or unavailable', function (int $status, string $expected): void {
    CadastreStub::current()->status('/api/v1/Parcely/1753233604', $status);
    $app = app_with_cadastre(CadastreStub::current());

    expect(cadastre_lookup($app))->toMatchArray(['status' => $expected, 'ownershipSheet' => null, 'plombs' => []]);
})->with([
    'limit used up' => [429, 'limitReached'],
    'server error' => [500, 'unavailable'],
]);

it('gives up on an API that does not answer in time', function (): void {
    CadastreStub::current()->status('/api/v1/Parcely/1753233604', 200, delay: 3.0);
    $app = app_with_cadastre(CadastreStub::current(), timeout: '1');

    $admin = demo_admin($app);

    $started = microtime(as_float: true);
    $response = admin_request($app, 'GET', '/api/admin/parcels/1753233604/cadastre', session: $admin);
    $waited = microtime(as_float: true) - $started;

    expect(json_body($response))->toMatchArray(['status' => 'unavailable']);
    expect($waited)->toBeLessThan(2.5);
});

it('asks again after an outage instead of keeping it', function (): void {
    CadastreStub::current()->status('/api/v1/Parcely/1753233604', 500);
    $app = app_with_cadastre(CadastreStub::current());

    cadastre_lookup($app);
    cadastre_lookup($app);

    expect(CadastreStub::current()->requests())->toHaveCount(2);
});

it('looks a parcel up by katastrální území and parcelní číslo when its id is unknown', function (
    int $id,
    array $query,
): void {
    CadastreStub::current()->replay('/api/v1/Parcely/' . $id, 'parcel-not-found.http');
    CadastreStub::current()->status('/api/v1/Parcely/Vyhledani', 500);
    $app = app_with_cadastre(CadastreStub::current());

    cadastre_lookup($app, $id);

    expect(CadastreStub::current()->requests())->toBe([
        ['path' => '/api/v1/Parcely/' . $id, 'query' => [], 'apiKey' => STUB_HEADER_VALUE],
        ['path' => '/api/v1/Parcely/Vyhledani', 'query' => $query, 'apiKey' => STUB_HEADER_VALUE],
    ]);
})->with([
    'st. 11/4' => [
        LOOKUP_PARCEL,
        [
            'KodKatastralnihoUzemi' => '659541',
            'TypParcely' => 'PKN',
            'DruhCislovaniParcely' => '1',
            'KmenoveCisloParcely' => '11',
            'PoddeleniCislaParcely' => '4',
        ],
    ],
    // 1343 in KÚ Jičín has no subdivision, so none is sent
    '1343' => [
        1_761_711_604,
        [
            'KodKatastralnihoUzemi' => '659541',
            'TypParcely' => 'PKN',
            'DruhCislovaniParcely' => '2',
            'KmenoveCisloParcely' => '1343',
        ],
    ],
]);

it('never sends the API key to the browser', function (): void {
    CadastreStub::current()->replay('/api/v1/Parcely/1753233604', 'parcel-unauthorized.http');
    $app = app_with_cadastre(CadastreStub::current());
    $admin = demo_admin($app);

    foreach ([
        '/api/admin/session',
        '/api/admin/parcels/1753233604',
        '/api/admin/parcels/1753233604/cadastre',
    ] as $path) {
        expect((string) admin_request($app, 'GET', $path, session: $admin)->getBody())
            ->not
            ->toContain(STUB_HEADER_VALUE);
    }
    foreach (['/api/parcels/1753233604', '/api/datasets', '/api/health'] as $path) {
        expect((string) $app->handle(new ServerRequest('GET', $path))->getBody())->not->toContain(STUB_HEADER_VALUE);
    }
});

it('shows the list vlastnictví number, the plomby and the calls left', function (): void {
    CadastreStub::current()->replay('/api/v1/Parcely/1753233604', 'parcel-1753233604.http');
    CadastreStub::current()->replay('/api/v1/AplikacniSluzby/StavUctu', 'account.http');
    $app = app_with_cadastre(CadastreStub::current());

    // The API knows the parcel by its RÚIAN id. Nahlížení do KN also shows st. 11/4 on list
    // vlastnictví 10001 (docs/research/overene-zdroje.md). It was the first call of the day.
    expect(cadastre_lookup($app))->toMatchArray([
        'status' => 'found',
        'ownershipSheet' => 10_001,
        'plombs' => [],
        'callsMade' => 1,
        'callLimit' => 500,
        'dataAsOf' => '2026-12-15T14:00:00',
    ]);
});

it('says when the number of calls was read, also for an answer kept from before', function (): void {
    CadastreStub::current()->replay('/api/v1/Parcely/1761072604', 'parcel-1761072604.http');
    CadastreStub::current()->replay('/api/v1/AplikacniSluzby/StavUctu', 'account.http');
    $clock = new FrozenClock('2026-12-15T10:00:00+01:00');
    $app = app_with_cadastre(CadastreStub::current(), clock: $clock);

    $fresh = cadastre_lookup($app, LOOKUP_LAND_PARCEL);
    $clock->set('2026-12-16T09:00:00+01:00');
    $kept = cadastre_lookup($app, LOOKUP_LAND_PARCEL);

    $readAt = static fn(array $lookup): int => new DateTimeImmutable(
        is_string($lookup['callsAsOf']) ? $lookup['callsAsOf'] : '',
    )->getTimestamp();
    $start = new DateTimeImmutable('2026-12-15T10:00:00+01:00')->getTimestamp();
    expect($readAt($fresh))->toBe($start);
    expect($readAt($kept))->toBe($start);
});

it('finds a parcel by its parcelní číslo when the API does not know its id', function (): void {
    CadastreStub::current()->replay('/api/v1/Parcely/1753233604', 'parcel-not-found.http');
    CadastreStub::current()->replay('/api/v1/Parcely/Vyhledani', 'parcel-search-1753233604.http');
    CadastreStub::current()->replay('/api/v1/AplikacniSluzby/StavUctu', 'account.http');
    $app = app_with_cadastre(CadastreStub::current());

    expect(cadastre_lookup($app))->toMatchArray(['status' => 'found', 'ownershipSheet' => 10_001, 'callsMade' => 2]);
});

it('says when the cadastre knows the parcel neither by id nor by parcelní číslo', function (): void {
    CadastreStub::current()->replay('/api/v1/Parcely/1761072604', 'parcel-not-found.http');
    CadastreStub::current()->replay('/api/v1/Parcely/Vyhledani', 'parcel-search-none.http');
    CadastreStub::current()->replay('/api/v1/AplikacniSluzby/StavUctu', 'account.http');
    $app = app_with_cadastre(CadastreStub::current());

    expect(cadastre_lookup($app, LOOKUP_LAND_PARCEL))->toMatchArray([
        'status' => 'notFound',
        'ownershipSheet' => null,
        'plombs' => [],
    ]);
});

it('keeps an answer for 24 hours and asks for the call limit once a day', function (): void {
    CadastreStub::current()->replay('/api/v1/Parcely/1761072604', 'parcel-1761072604.http');
    CadastreStub::current()->replay('/api/v1/AplikacniSluzby/StavUctu', 'account.http');
    $clock = new FrozenClock('2026-12-15T10:00:00+01:00');
    $app = app_with_cadastre(CadastreStub::current(), clock: $clock);

    // 1042/16 in KÚ Jičín is on list vlastnictví 9589 as the API answered.
    cadastre_lookup($app, LOOKUP_LAND_PARCEL);
    $clock->set('2026-12-16T09:59:00+01:00');
    expect(cadastre_lookup($app, LOOKUP_LAND_PARCEL))->toMatchArray(['ownershipSheet' => 9_589, 'callLimit' => 500]);
    expect(array_column(CadastreStub::current()->requests(), 'path'))->toBe([
        '/api/v1/Parcely/1761072604',
        '/api/v1/AplikacniSluzby/StavUctu',
    ]);

    $clock->set('2026-12-16T10:01:00+01:00');
    cadastre_lookup($app, LOOKUP_LAND_PARCEL);
    expect(array_column(CadastreStub::current()->requests(), 'path'))->toHaveCount(4);
});

/*
 * The contract with the real API, on demand and with the key from .env:
 * docker compose run --rm -e CADASTRE_LIVE_TEST=1 tools composer test -- --filter=live
 * It spends up to two calls of the key, so a plain test run leaves it out.
 */
it('reads the real API (live)', function (): void {
    $app = TestApp::bootWithParcels(environment: [
        'APP_DEMO' => '1',
        'CADASTRE_API_KEY' => (string) getenv('CADASTRE_API_KEY'),
    ]);

    expect(cadastre_lookup($app))->toMatchArray(['status' => 'found', 'ownershipSheet' => 10_001]);
})->skip(
    getenv('CADASTRE_LIVE_TEST') !== '1' || in_array(getenv('CADASTRE_API_KEY'), [false, ''], strict: true),
    'Runs only with CADASTRE_LIVE_TEST=1 and CADASTRE_API_KEY set',
);
