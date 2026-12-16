<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Tests\Support\TestApp;

const TERRAIN = TestApp::MAP_DATA_DIRECTORY . '/terrain.pmtiles';

beforeEach(function (): void {
    if (is_file(TERRAIN)) {
        unlink(TERRAIN);
    }
});

it('cuts the terrain of the imported okres out of the Mapterhorn archives', function (): void {
    $app = TestApp::bootWithParcels();
    unlink(TERRAIN);

    TestApp::run($app, ['command' => 'terrain:extract']);

    // Obec Jičín reaches from 15.3284 E to 15.4279 E and from 50.3957 N to 50.4598 N.
    [$west, $south, $east, $north] = pmtiles_bounds(TERRAIN);
    expect($west)
        ->toBeLessThan(15.3284 - 0.1)
        ->and($south)
        ->toBeLessThan(50.3957 - 0.1)
        ->and($east)
        ->toBeGreaterThan(15.4279 + 0.1)
        ->and($north)
        ->toBeGreaterThan(50.4598 + 0.1);
    // Zoom 13 comes from the second archive, which covers the Czech Republic from that zoom on.
    $header = (string) file_get_contents(TERRAIN, length: 127);
    expect(ord($header[100]))->toBe(0)->and(ord($header[101]))->toBe(13);
});

it('cuts the terrain with an import and keeps it while the territory stays', function (): void {
    $app = TestApp::bootWithParcels();
    expect(TERRAIN)->toBeFile();
    $before = fileinode(TERRAIN);

    TestApp::importParcels($app);

    clearstatcache();
    expect(fileinode(TERRAIN))->toBe($before);
});

it('finishes the import when the terrain cannot be reached', function (): void {
    $app = TestApp::boot(environment: ['TERRAIN_SOURCE' => '/nowhere']);
    TestApp::run($app, ['command' => 'migrate']);

    $output = TestApp::importParcels($app);

    expect($output)->toContain('terrain:extract')->and(file_exists(TERRAIN))->toBeFalse();
});

it('needs imported data to know where to cut the terrain', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);

    $console = new ApplicationTester($app->console());
    $console->run(['command' => 'terrain:extract']);

    expect($console->getStatusCode())->not->toBe(0)->and($console->getDisplay())->toContain('ruian:import');
});

it('gives the shape of a parcel for its 3D preview', function (): void {
    $app = TestApp::bootWithParcels();

    $response = $app->handle(new ServerRequest('GET', '/api/parcels/1753233604/shape'));

    expect($response->getStatusCode())->toBe(200);
    /** @var array{type: string, coordinates: list<list<array{float, float}>>} $shape */
    $shape = json_body($response);
    $ring = $shape['coordinates'][0];
    // st. 11/4 stands on Valdštejnovo náměstí, 15.3507 E 50.4360 N, and has 1 m².
    expect($shape['type'])
        ->toBe('Polygon')
        ->and($ring[0])
        ->toBe($ring[count($ring) - 1])
        ->and(abs($ring[0][0] - 15.3507))
        ->toBeLessThan(0.002)
        ->and(abs($ring[0][1] - 50.436))
        ->toBeLessThan(0.002);
});

it('has no shape of an unknown parcel', function (): void {
    $app = TestApp::bootWithParcels();

    expect($app->handle(new ServerRequest('GET', '/api/parcels/1/shape'))->getStatusCode())->toBe(404);
});
