<?php

declare(strict_types=1);

use Viagem\Kernel\Application;
use Viagem\Tests\Support\TestApp;

/*
 * What the admin map adds to the public one: attributes of parcels for feature state, and
 * blocks of contiguous farmland.
 */

/**
 * @return array<string, mixed>
 */
function admin_get(Application $app, string $path): array
{
    $response = admin_request($app, 'GET', $path, session: demo_admin($app));
    expect($response->getStatusCode())->toBe(200);

    /** @var array<string, mixed> */
    return json_body($response);
}

it('gives the map the price, třídy ochrany and BPEJ of every parcel with bonitované díly', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    /** @var array{ids: list<int>, basePrice: list<int|null>, protectionClasses: list<string>, bpej: list<string>} $attributes */
    $attributes = admin_get($app, '/api/admin/parcels/attributes');

    // 100 parcels of the Jičín excerpt have bonitované díly, buildings and forest have none.
    expect($attributes['ids'])->toHaveCount(100);
    expect($attributes['ids'])->not->toContain(1_753_233_604);
    $index = (int) array_search(1_761_072_604, $attributes['ids'], strict: true);
    // 1042/16: 118 896,59 Kč rounded, třídy I and IV, three BPEJ
    expect([
        $attributes['basePrice'][$index] ?? null,
        $attributes['protectionClasses'][$index] ?? null,
        $attributes['bpej'][$index] ?? null,
    ])->toBe([118_897, '14', '31000,32001,32011']);
});

it('keeps the attributes of parcels from the public', function (): void {
    $app = TestApp::bootWithParcels();

    expect(admin_request($app, 'GET', '/api/admin/parcels/attributes')->getStatusCode())->toBe(401);
    expect(admin_request($app, 'GET', '/api/admin/blocks?minArea=1')->getStatusCode())->toBe(401);
});

it('finds blocks of contiguous farmland above an area', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    /** @var array{blocks: list<array{area: int, parcels: list<int>}>} $found */
    $found = admin_get($app, '/api/admin/blocks?minArea=24000');

    // Checked against the union of the parcels of druh 2 to 7 split into separate polygons.
    // The fields around 1726/1 and the gardens around 1042/16 are larger, the orchards around
    // 1089/8 with 23 516 m² are smaller.
    expect(array_column($found['blocks'], 'area'))->toBe([161_890, 46_629, 24_425]);
    expect(array_map(count(...), array_column($found['blocks'], 'parcels')))->toBe([28, 39, 4]);
    // 1722/11, 1722/15, 1722/17 and 1722/18
    expect($found['blocks'][2]['parcels'])->toBe([2_526_530_604, 2_526_534_604, 2_526_536_604, 2_526_537_604]);
});

it('needs the least area of a block', function (string $query): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);

    $response = admin_request($app, 'GET', '/api/admin/blocks' . $query, session: demo_admin($app));

    expect($response->getStatusCode())->toBe(400);
})->with(['none' => [''], 'not a number' => ['?minArea=many'], 'zero' => ['?minArea=0']]);
