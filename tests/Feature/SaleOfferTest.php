<?php

declare(strict_types=1);

use Viagem\Offers\SubmissionLimit;
use Viagem\Tests\Support\FrozenClock;
use Viagem\Tests\Support\TestApp;
use Viagem\Tests\Support\TestDatabase;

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
    'a consent text version we never had' => [['consentVersion' => '2020-01-01'], ['consent']],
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

it('stores the consent version the server knows', function (): void {
    $app = TestApp::bootWithParcels();
    submit_offer($app, offer());

    $statement = TestDatabase::connect()->query('SELECT DISTINCT consent_version FROM sale_offer');

    expect($statement === false ? [] : $statement->fetchAll(PDO::FETCH_COLUMN))->toBe(['2026-12-15']);
});

it('does not count an invalid offer against the limit', function (): void {
    $app = TestApp::bootWithParcels();

    foreach (range(start: 1, end: 6) as $_) {
        expect(submit_offer($app, offer(['name' => '']))->getStatusCode())->toBe(422);
    }

    expect(submit_offer($app, offer())->getStatusCode())->toBe(201);
});

it('lets one address claim only five places in the window, one after the other', function (): void {
    TestApp::run(TestApp::boot(), ['command' => 'migrate']);
    $limit = new SubmissionLimit(TestDatabase::connect(), new FrozenClock('2026-12-15T10:00:00+01:00'));

    $claims = array_map(static fn(int $_): bool => $limit->claim('203.0.113.10'), range(start: 1, end: 7));

    expect($claims)->toBe([true, true, true, true, true, false, false]);
});
