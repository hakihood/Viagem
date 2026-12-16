<?php

declare(strict_types=1);

use Viagem\Tests\Support\FrozenClock;
use Viagem\Tests\Support\TestApp;

it('lists the sale offers for the admin only, newest first', function (): void {
    $clock = new FrozenClock('2026-12-14T09:30:00+01:00');
    $app = TestApp::bootWithParcels($clock, ['APP_DEMO' => '1']);
    submit_offer($app, offer(['parcels' => [['id' => BUILDING_PARCEL, 'share' => null]]]));
    $clock->set('2026-12-15T10:00:00+01:00');
    submit_offer($app, offer(['email' => '', 'phone' => '+420 000 000 000']), ip: '203.0.113.11');

    expect(admin_request($app, 'GET', '/api/admin/offers')->getStatusCode())->toBe(401);

    $response = admin_request($app, 'GET', '/api/admin/offers', session: demo_admin($app));
    expect($response->getStatusCode())->toBe(200);
    /** @var array{offers: list<array<string, mixed>>} $body */
    $body = json_body($response);

    expect($body['offers'])->toHaveCount(2);
    expect($body['offers'][0])->toMatchArray([
        'submittedAt' => '2026-12-15T09:00:00+00:00',
        'name' => 'Majitel z testu',
        'email' => null,
        'phone' => '+420 000 000 000',
        'parcelCount' => 2,
        // 36 467 m² of 1726/1 and 1 m² of st. 11/4, as registered in the fixture
        'area' => 36_468,
    ]);
    expect($body['offers'][1])->toMatchArray([
        'submittedAt' => '2026-12-14T08:30:00+00:00',
        'email' => 'majitel@example.com',
        'parcelCount' => 1,
        'area' => 1,
    ]);
});

it('shows an offer with its parcels and the stated podíl', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    submit_offer($app, offer());
    $admin = demo_admin($app);
    /** @var array{offers: list<array{id: int}>} $list */
    $list = json_body(admin_request($app, 'GET', '/api/admin/offers', session: $admin));

    $response = admin_request($app, 'GET', '/api/admin/offers/' . $list['offers'][0]['id'], session: $admin);

    expect($response->getStatusCode())->toBe(200);
    /** @var array{parcels: list<array<string, mixed>>, totals: array<string, mixed>, consentVersion: string, bounds: list<float>} $offer */
    $offer = json_body($response);
    expect($offer['consentVersion'])->toBe('2026-12-15');
    expect($offer['parcels'])->toHaveCount(2);
    expect($offer['parcels'][0])->toMatchArray([
        'id' => FIELD_PARCEL,
        'number' => '1726/1',
        'cadastralArea' => 'Jičín',
        'area' => 36_467,
        'share' => '1/4',
        // The whole parcel, the podíl is not applied: 2 738 × 18,08 + 33 497 × 16,52 + 232 × 6,35
        'basePrice' => 604_346.68,
    ]);
    expect($offer['parcels'][1])->toMatchArray([
        'id' => BUILDING_PARCEL,
        'number' => 'st. 11/4',
        'share' => null,
        'basePrice' => null,
    ]);
    // A stavební parcela has no price from BPEJ, so one of two parcels is undetermined.
    expect($offer['totals'])->toBe(['count' => 2, 'area' => 36_468, 'basePrice' => 604_346.68, 'undetermined' => 1]);
    // Both parcels lie in Jičín.
    [$west, $south, $east, $north] = $offer['bounds'];
    expect($west)->toBeBetween(15.3, 15.4)->and($east)->toBeBetween(15.3, 15.4);
    expect($south)->toBeBetween(50.4, 50.5)->and($north)->toBeBetween(50.4, 50.5);
});

it('leaves a parcel the cadastre cancelled out of the totals of an offer and counts it apart', function (): void {
    $app = TestApp::boot(clock: new FrozenClock('2026-12-02T01:00:00+01:00'), environment: ['APP_DEMO' => '1']);
    TestApp::run($app, ['command' => 'migrate']);
    // Jičín, and Kopidlno with 26 in KÚ Pševes, which the change file of 2026-12-01 cancels.
    TestApp::importParcels($app, TestApp::MUNICIPALITY, 573_060);
    $cancelled = 1_855_156_604;
    submit_offer($app, offer([
        'parcels' => [['id' => FIELD_PARCEL, 'share' => null], ['id' => $cancelled, 'share' => null]],
    ]));
    TestApp::run($app, ['command' => 'ruian:sync']);
    $admin = demo_admin($app);
    /** @var array{offers: list<array{id: int}>} $list */
    $list = json_body(admin_request($app, 'GET', '/api/admin/offers', session: $admin));

    /** @var array{parcels: list<array<string, mixed>>, totals: array<string, mixed>, cancelled: int} $offer */
    $offer = json_body(admin_request($app, 'GET', '/api/admin/offers/' . $list['offers'][0]['id'], session: $admin));

    // The offer still lists it, but nothing is known of it any more.
    expect($offer['parcels'][1])->toMatchArray(['id' => $cancelled, 'number' => null, 'basePrice' => null]);
    expect($offer['totals'])->toBe(['count' => 1, 'area' => 36_467, 'basePrice' => 604_346.68, 'undetermined' => 0]);
    expect($offer['cancelled'])->toBe(1);
});

it('answers 404 for an offer that does not exist', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    $response = admin_request($app, 'GET', '/api/admin/offers/999', session: demo_admin($app));

    expect($response->getStatusCode())->toBe(404);
});

it('lets the admin delete an offer on request, with the CSRF token', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    $token = deletion_token(submit_offer($app, offer()));
    $admin = demo_admin($app);
    /** @var array{offers: list<array{id: int}>} $list */
    $list = json_body(admin_request($app, 'GET', '/api/admin/offers', session: $admin));
    $path = '/api/admin/offers/' . $list['offers'][0]['id'];

    expect(admin_request($app, 'DELETE', $path, session: ['cookie' => $admin['cookie']])->getStatusCode())->toBe(403);
    expect(admin_request($app, 'DELETE', $path, session: $admin)->getStatusCode())->toBe(204);
    expect(admin_request($app, 'GET', $path, session: $admin)->getStatusCode())->toBe(404);
    expect(delete_offer($app, $token)->getStatusCode())->toBe(404);
});
