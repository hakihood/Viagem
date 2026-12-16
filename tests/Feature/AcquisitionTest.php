<?php

declare(strict_types=1);

use Viagem\Kernel\Application;
use Viagem\Tests\Support\FrozenClock;
use Viagem\Tests\Support\TestApp;

/*
 * Stav výkupu of parcels: set by the admin, with its history, and given to the map.
 */

/**
 * @param array{cookie: string, csrf: string} $admin
 * @return array<string, mixed>
 */
function set_acquisition(Application $app, int $parcel, ?string $status, #[SensitiveParameter] array $admin): array
{
    $response = admin_request(
        $app,
        'PUT',
        sprintf('/api/admin/parcels/%d/acquisition', $parcel),
        ['status' => $status],
        $admin,
    );
    expect($response->getStatusCode())->toBe(200);

    /** @var array<string, mixed> */
    return json_body($response);
}

it('sets and changes the stav výkupu of a parcel and keeps its history', function (): void {
    $clock = new FrozenClock('2026-12-14T09:30:00+01:00');
    $app = TestApp::bootWithParcels($clock, ['APP_DEMO' => '1']);
    $admin = demo_admin($app);
    $path = sprintf('/api/admin/parcels/%d/acquisition', FIELD_PARCEL);

    expect(json_body(admin_request($app, 'GET', $path, session: $admin)))->toBe(['status' => null, 'history' => []]);

    set_acquisition($app, FIELD_PARCEL, 'interest', $admin);
    $clock->set('2026-12-14T11:00:00+01:00');
    // Setting the same stav again is no change.
    set_acquisition($app, FIELD_PARCEL, 'interest', $admin);
    set_acquisition($app, FIELD_PARCEL, 'negotiating', $admin);
    $clock->set('2026-12-14T12:00:00+01:00');
    $answer = set_acquisition($app, FIELD_PARCEL, null, $admin);

    $expected = [
        'status' => null,
        'history' => [
            ['status' => null, 'changedAt' => '2026-12-14T11:00:00+00:00', 'username' => 'admin'],
            ['status' => 'negotiating', 'changedAt' => '2026-12-14T10:00:00+00:00', 'username' => 'admin'],
            ['status' => 'interest', 'changedAt' => '2026-12-14T08:30:00+00:00', 'username' => 'admin'],
        ],
    ];
    expect($answer)->toBe($expected);
    expect(json_body(admin_request($app, 'GET', $path, session: $admin)))->toBe($expected);
});

it('gives the map only the parcels that have a stav výkupu, with a point for far zooms', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    $admin = demo_admin($app);
    set_acquisition($app, FIELD_PARCEL, 'acquired', $admin);
    set_acquisition($app, BUILDING_PARCEL, 'rejected', $admin);
    set_acquisition($app, 1_761_072_604, 'interest', $admin);
    set_acquisition($app, 1_761_072_604, null, $admin);

    /** @var array{ids: list<int>, statuses: list<string>, points: list<array{float, float}>} $map */
    $map = json_body(admin_request($app, 'GET', '/api/admin/acquisition', session: $admin));

    expect($map['ids'])->toBe([BUILDING_PARCEL, FIELD_PARCEL]);
    expect($map['statuses'])->toBe(['rejected', 'acquired']);
    expect($map['points'])->toHaveCount(2);
    // Both parcels lie in Jičín.
    foreach ($map['points'] as [$longitude, $latitude]) {
        expect($longitude)->toBeBetween(15.3, 15.4)->and($latitude)->toBeBetween(50.4, 50.5);
    }
});

it('refuses an unknown stav, an unknown parcel and anyone but the admin', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    $admin = demo_admin($app);
    $path = sprintf('/api/admin/parcels/%d/acquisition', FIELD_PARCEL);

    expect(admin_request($app, 'PUT', $path, ['status' => 'sold'], $admin)->getStatusCode())->toBe(422);
    expect(admin_request($app, 'PUT', $path, [], $admin)->getStatusCode())->toBe(422);
    expect(
        admin_request(
            $app,
            'PUT',
            '/api/admin/parcels/1/acquisition',
            ['status' => 'interest'],
            $admin,
        )->getStatusCode(),
    )
        ->toBe(404);
    expect(admin_request($app, 'PUT', $path, ['status' => 'interest'], ['cookie' => $admin['cookie']])->getStatusCode())
        ->toBe(403);
    expect(admin_request($app, 'GET', $path)->getStatusCode())->toBe(401);
    expect(admin_request($app, 'GET', '/api/admin/acquisition')->getStatusCode())->toBe(401);
});
