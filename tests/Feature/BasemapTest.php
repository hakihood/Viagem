<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Tests\Support\FrozenClock;
use Viagem\Tests\Support\TestApp;

/** A real excerpt of the Protomaps build of 14. 12. 2026 around the centre of Jičín. */
const PROTOMAPS_EXCERPT = __DIR__ . '/../Fixtures/protomaps/basemap-20261214-jicin.pmtiles';

beforeEach(function (): void {
    if (is_file(TestApp::MAP_DATA_DIRECTORY . '/basemap.pmtiles')) {
        unlink(TestApp::MAP_DATA_DIRECTORY . '/basemap.pmtiles');
    }
});

it('cuts the basemap of the imported okres out of a Protomaps build', function (): void {
    $app = TestApp::bootWithParcels();

    TestApp::run($app, ['command' => 'basemap:extract', '--source' => PROTOMAPS_EXCERPT]);

    // The imported obec Jičín reaches a few kilometres around the square, 15.3507 E 50.4360 N,
    // and the basemap some 10 to 17 km further.
    [$west, $south, $east, $north] = pmtiles_bounds(TestApp::MAP_DATA_DIRECTORY . '/basemap.pmtiles');
    expect($west)
        ->toBeBetween(15.1, 15.3507)
        ->and($east)
        ->toBeBetween(15.3507, 15.6)
        ->and($south)
        ->toBeBetween(50.2, 50.436)
        ->and($north)
        ->toBeBetween(50.436, 50.65);
});

it('records the date of the OpenStreetMap data in the basemap', function (): void {
    $app = TestApp::bootWithParcels();

    TestApp::run($app, ['command' => 'basemap:extract', '--source' => PROTOMAPS_EXCERPT]);

    // The metadata of the excerpt: planetiler:osm:osmosisreplicationtime 2026-12-14T04:00:00Z
    expect(json_body($app->handle(new ServerRequest('GET', '/api/datasets'))))->toMatchArray([
        'basemap' => ['date' => '2026-12-14'],
    ]);
});

it('needs imported data to know where to cut', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);

    $console = new ApplicationTester($app->console());
    $console->run(['command' => 'basemap:extract', '--source' => PROTOMAPS_EXCERPT]);

    expect($console->getStatusCode())
        ->not
        ->toBe(0)
        ->and($console->getDisplay())
        ->toContain('ruian:import')
        ->and(file_exists(TestApp::MAP_DATA_DIRECTORY . '/basemap.pmtiles'))
        ->toBeFalse();
});

it('cuts the basemap again when an import changes the territory', function (): void {
    $app = TestApp::bootWithParcels();
    $basemap = TestApp::MAP_DATA_DIRECTORY . '/basemap.pmtiles';

    // Obec Jičín reaches from 15.3284 E to 15.4279 E and from 50.3957 N to 50.4598 N, so the
    // basemap reaches past it on every side, far enough for the whole okres view.
    [$west, $south, $east, $north] = pmtiles_bounds($basemap);
    expect($west)
        ->toBeLessThan(15.3284 - 0.1)
        ->and($east)
        ->toBeGreaterThan(15.4279 + 0.1)
        ->and($south)
        ->toBeLessThan(50.3957 - 0.1)
        ->and($north)
        ->toBeGreaterThan(50.4598 + 0.1);

    // Veliš lies west of Jičín, from 15.2967 E.
    TestApp::importParcels($app, TestApp::OTHER_MUNICIPALITY);

    expect(pmtiles_bounds($basemap)[0])->toBeLessThan(15.2967 - 0.1);
});

it('cuts the basemap when a sync on an empty database imports the okres', function (): void {
    $app = TestApp::boot(clock: new FrozenClock('2026-12-02T01:00:00+01:00'));
    TestApp::run($app, ['command' => 'migrate']);

    TestApp::run($app, ['command' => 'ruian:sync']);

    expect(TestApp::MAP_DATA_DIRECTORY . '/basemap.pmtiles')->toBeFile();
});

it('keeps the basemap when an import leaves the territory as it was', function (): void {
    $app = TestApp::bootWithParcels();
    $basemap = TestApp::MAP_DATA_DIRECTORY . '/basemap.pmtiles';
    $before = fileinode($basemap);

    TestApp::importParcels($app);

    clearstatcache();
    expect(fileinode($basemap))->toBe($before);
});
