<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Viagem\Kernel\Application;
use Viagem\Tests\Support\FrozenClock;
use Viagem\Tests\Support\TestApp;
use Viagem\Tests\Support\TestDatabase;

/*
 * Contact details in these tests use reserved values that belong to no one: the
 * example.com domain (RFC 2606) and IP addresses from TEST-NET-3 (RFC 5737).
 * The parcels are real, from the RÚIAN excerpt of Jičín.
 */

/** st. 11/4 in KÚ Jičín, 1 m² in the fixture. */
const BUILDING_PARCEL = 1_753_233_604;

/** 1726/1 in KÚ Jičín, orná půda of 36 467 m² in the fixture. */
const FIELD_PARCEL = 1_762_045_604;

/**
 * @param array<mixed> $body
 */
function submit_offer(Application $app, array $body, string $ip = '203.0.113.10'): ResponseInterface
{
    return $app->handle(new ServerRequest(
        'POST',
        '/api/offers',
        ['Content-Type' => 'application/json'],
        json_encode($body, JSON_THROW_ON_ERROR),
        '1.1',
        ['REMOTE_ADDR' => $ip],
    ));
}

/**
 * @param array<mixed> $changes
 * @return array<mixed> a valid offer, changed by $changes
 */
function offer(array $changes = []): array
{
    return [
        'parcels' => [['id' => FIELD_PARCEL, 'share' => '1/4'], ['id' => BUILDING_PARCEL, 'share' => null]],
        'name' => 'Majitel z testu',
        'email' => 'majitel@example.com',
        'phone' => '',
        'consent' => true,
        'consentVersion' => '2026-12-15',
        'website' => '',
        ...$changes,
    ];
}

function delete_offer(Application $app, #[SensitiveParameter] string $token): ResponseInterface
{
    return $app->handle(
        new ServerRequest('POST', '/api/offers/deletion', ['Content-Type' => 'application/json'], json_encode([
            'token' => $token,
        ], JSON_THROW_ON_ERROR)),
    );
}

function deletion_token(ResponseInterface $response): string
{
    expect($response->getStatusCode())->toBe(201);
    /** @var array{deletionToken: string} $body */
    $body = json_body($response);

    return $body['deletionToken'];
}

it('takes an offer and deletes it once with its private token', function (): void {
    $app = TestApp::bootWithParcels();

    $token = deletion_token(submit_offer($app, offer()));

    expect($token)->toMatch('/^[0-9a-f]{64}$/');
    expect(delete_offer($app, $token)->getStatusCode())->toBe(204);
    expect(delete_offer($app, $token)->getStatusCode())->toBe(404);
});

it('keeps the offer when the deletion token is wrong', function (): void {
    $app = TestApp::bootWithParcels();
    $token = deletion_token(submit_offer($app, offer()));

    expect(delete_offer($app, token: str_repeat('0', times: 64))->getStatusCode())->toBe(404);
    expect(delete_offer($app, 'not a token')->getStatusCode())->toBe(404);
    expect(delete_offer($app, $token)->getStatusCode())->toBe(204);
});

it('stores only a hash of the deletion token', function (): void {
    $app = TestApp::bootWithParcels();
    $token = deletion_token(submit_offer($app, offer()));

    $dump = database_dump();

    expect($dump)->not->toContain($token);
});

/**
 * Every stored value of the sale offers, to prove a secret is not among them.
 */
function database_dump(): string
{
    $statement = TestDatabase::connect()->prepare("
        SELECT concat_ws(E'\\n',
            (SELECT string_agg(t::text, E'\\n') FROM sale_offer t),
            (SELECT string_agg(t::text, E'\\n') FROM sale_offer_parcel t),
            (SELECT string_agg(t::text, E'\\n') FROM sale_offer_attempt t))
    ");
    $statement->execute();

    return strval($statement->fetchColumn());
}

/**
 * @param array<string, mixed> $changes
 * @param list<string> $fields
 */
it('turns down an offer that misses what it needs', function (array $changes, array $fields): void {
    $app = TestApp::bootWithParcels();

    $response = submit_offer($app, offer($changes));

    expect($response->getStatusCode())->toBe(422);
    expect(json_body($response))->toBe(['error' => 'invalid', 'fields' => $fields]);
})->with([
    'no parcels' => [['parcels' => []], ['parcels']],
    'a parcel we do not know' => [['parcels' => [['id' => 1, 'share' => null]]], ['parcels']],
    'the same parcel twice' => [
        ['parcels' => [['id' => FIELD_PARCEL, 'share' => null], ['id' => FIELD_PARCEL, 'share' => '1/2']]],
        ['parcels'],
    ],
    'a share larger than the parcel' => [['parcels' => [['id' => FIELD_PARCEL, 'share' => '5/4']]], ['share']],
    'a share that is no fraction' => [['parcels' => [['id' => FIELD_PARCEL, 'share' => 'půlka']]], ['share']],
    'no name' => [['name' => '  '], ['name']],
    'neither email nor phone' => [['email' => '', 'phone' => ''], ['contact']],
    'an email that is none' => [['email' => 'majitel'], ['email']],
    'a phone that is none' => [['email' => '', 'phone' => '12 34'], ['phone']],
    'no consent' => [['consent' => false], ['consent']],
    'no consent text version' => [['consentVersion' => ''], ['consent']],
]);

it('takes a phone instead of an email', function (): void {
    $app = TestApp::bootWithParcels();

    $response = submit_offer($app, offer(['email' => '', 'phone' => '+420 000 000 000']));

    expect($response->getStatusCode())->toBe(201);
});

it('pretends to take an offer with the honeypot filled in, but stores nothing', function (): void {
    $app = TestApp::bootWithParcels();

    $response = submit_offer($app, offer(['website' => 'https://example.com']));

    expect($response->getStatusCode())->toBe(201);
    expect(delete_offer($app, deletion_token($response))->getStatusCode())->toBe(404);
});

it('limits how many offers one IP address submits in an hour', function (): void {
    $clock = new FrozenClock('2026-12-15T10:00:00+01:00');
    $app = TestApp::bootWithParcels($clock);

    foreach (range(start: 1, end: 5) as $_) {
        expect(submit_offer($app, offer(), ip: '203.0.113.10')->getStatusCode())->toBe(201);
    }

    $tooMany = submit_offer($app, offer(), ip: '203.0.113.10');
    expect($tooMany->getStatusCode())->toBe(429);
    expect(json_body($tooMany))->toBe(['error' => 'too_many_offers']);
    expect(submit_offer($app, offer(), ip: '203.0.113.11')->getStatusCode())->toBe(201);

    $clock->set('2026-12-15T11:00:01+01:00');
    expect(submit_offer($app, offer(), ip: '203.0.113.10')->getStatusCode())->toBe(201);
});
