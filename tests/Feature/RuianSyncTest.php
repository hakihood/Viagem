<?php

declare(strict_types=1);

use League\Route\Router;
use Nyholm\Psr7\ServerRequest;
use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Kernel\Application;
use Viagem\Kernel\Container;
use Viagem\Kernel\Module;
use Viagem\Kernel\RegisteredModules;
use Viagem\Ruian\ParcelListeners;
use Viagem\Tests\Support\FrozenClock;
use Viagem\Tests\Support\MvtDecoder;
use Viagem\Tests\Support\TestApp;

/*
 * The fixture change file is an excerpt of 20261201_ST_ZKSH, see
 * tests/Fixtures/ruian/make-change-excerpt.php. It chains on from the monthly files of
 * 2026-11-30. On 2026-12-01 the cadastre split 26 in KÚ Pševes (obec Kopidlno) into 26/1
 * and 26/2 and moved 47 m² of 910/1 in KÚ Kopidlno to the new 910/4.
 */

/** Obec Kopidlno, whose excerpt holds the parcels the change file touches. */
const KOPIDLNO = 573_060;

/** Obec Libuň, whose excerpt holds a parcel under a díl půdního bloku that the change file splits. */
const LIBUN = 573_124;

/** 26 in KÚ Pševes, 841 m², in ZaniklePrvky of the change file. */
const SPLIT_PARCEL = 1_855_156_604;

/** 26/1 in KÚ Pševes, 624 m², new in the change file. */
const NEW_PARCEL = 105_901_122_010;

/** 910/1 in KÚ Kopidlno, 1 015 m² in the monthly file and 968 m² in the change file. */
const SHRUNK_PARCEL = 1_777_662_604;

/**
 * Boots the app with the clock at 01:00 of the given day, when the nightly sync runs.
 */
function sync_app(string $day): Application
{
    $app = TestApp::boot(clock: new FrozenClock($day . 'T01:00:00+01:00'));
    TestApp::run($app, ['command' => 'migrate']);

    return $app;
}

/**
 * @return array<string, mixed>|null the public detail, null when the parcel does not exist
 */
function synced_parcel(Application $app, int $id): ?array
{
    $response = $app->handle(new ServerRequest('GET', '/api/parcels/' . $id));
    if ($response->getStatusCode() === 404) {
        return null;
    }
    expect($response->getStatusCode())->toBe(200);

    /** @var array<string, mixed> */
    return json_body($response);
}

function ruian_date(Application $app): string
{
    /** @var array{ruian: array{date: string}} $datasets */
    $datasets = json_body($app->handle(new ServerRequest('GET', '/api/datasets')));

    return $datasets['ruian']['date'];
}

it('applies the change file that chains on from the monthly files', function (): void {
    // On 2 December at 01:00 the file of 1 December is out, the file of 2 December is not yet.
    $app = sync_app('2026-12-02');
    TestApp::importParcels($app, KOPIDLNO, LIBUN);
    expect(synced_parcel($app, SPLIT_PARCEL)['area'] ?? null)
        ->toBe(841)
        ->and(synced_parcel($app, NEW_PARCEL))
        ->toBeNull()
        ->and(synced_parcel($app, SHRUNK_PARCEL)['area'] ?? null)
        ->toBe(1_015);

    $output = TestApp::run($app, ['command' => 'ruian:sync']);

    // Counted in the fixture files with a script independent of our reader: of the 25
    // parcels in the excerpt, 13 are in the excerpts of Kopidlno and Libuň and 5 are new
    // there. The other 7 lie in katastrální území that are not imported. 1 of the 3 567
    // zaniklé parcels is in the Kopidlno excerpt.
    expect($output)
        ->toContain('20261201_ST_ZKSH.xml.zip: 5 parcels added, 13 updated, 1 deleted')
        ->and(synced_parcel($app, SPLIT_PARCEL))
        ->toBeNull()
        ->and(synced_parcel($app, NEW_PARCEL))
        ->toMatchArray(['number' => '26/1', 'area' => 624])
        ->and(synced_parcel($app, SHRUNK_PARCEL)['area'] ?? null)
        ->toBe(968);
});

it('leaves out the parcels of katastrální území that are not imported', function (): void {
    $app = sync_app('2026-12-02');
    TestApp::importParcels($app, KOPIDLNO, LIBUN);

    TestApp::run($app, ['command' => 'ruian:sync']);

    // 49/1 in KÚ Kbelnice, okres Jičín, and 49/6 in KÚ 619116, which has no boundary in the file.
    expect(synced_parcel($app, id: 1_772_267_604))
        ->toBeNull()
        ->and(synced_parcel($app, id: 104_723_093_010))
        ->toBeNull();
});

it('shows the day of the last change file as the date of the data', function (): void {
    $app = sync_app('2026-12-02');
    TestApp::importParcels($app, KOPIDLNO, LIBUN);
    expect(ruian_date($app))->toBe('2026-11-30');

    TestApp::run($app, ['command' => 'ruian:sync']);

    expect(ruian_date($app))->toBe('2026-12-01');
});

it('imports the whole okres when a change file in the chain is missing', function (): void {
    $app = sync_app('2026-12-02');
    // The data of October. The fixtures hold no change file of November, so the file of
    // 1 December, which follows the one of 30 November, does not chain on.
    TestApp::run($app, ['command' => 'ruian:import', '--municipality' => ['573728'], '--date' => '2026-10-31']);
    expect(ruian_date($app))->toBe('2026-10-31');

    $output = TestApp::run($app, ['command' => 'ruian:sync']);

    expect($output)
        ->toContain('20261201_ST_ZKSH.xml.zip does not chain on from 2026-10-31')
        ->toContain('Okres 3604: 4 obce')
        ->toContain('20261201_ST_ZKSH.xml.zip: 5 parcels added, 13 updated, 1 deleted')
        ->and(ruian_date($app))
        ->toBe('2026-12-01')
        ->and(synced_parcel($app, NEW_PARCEL))
        ->not->toBeNull();
});

it('imports the whole okres when an earlier import stopped halfway', function (): void {
    $app = sync_app('2026-12-02');
    TestApp::importParcels($app, KOPIDLNO, LIBUN);
    // Obec 1 has no file, so the import fails after Kopidlno is in.
    $console = new ApplicationTester($app->console());
    $console->run([
        'command' => 'ruian:import',
        '--municipality' => [(string) KOPIDLNO, '1'],
        '--date' => '2026-11-30',
    ]);
    expect($console->getStatusCode())->not->toBe(0);

    $output = TestApp::run($app, ['command' => 'ruian:sync']);

    expect($output)->toContain('Okres 3604: 4 obce')->and(ruian_date($app))->toBe('2026-12-01');
});

it('imports the whole okres first on an empty database', function (): void {
    $app = sync_app('2026-12-02');

    $output = TestApp::run($app, ['command' => 'ruian:sync']);

    expect($output)
        ->toContain('Okres 3604: 4 obce')
        ->toContain('20261201_ST_ZKSH.xml.zip: 5 parcels added, 13 updated, 1 deleted')
        ->and(ruian_date($app))
        ->toBe('2026-12-01');
});

it('imports the okres of the setting when the command is not given one', function (): void {
    $app = TestApp::boot(clock: new FrozenClock('2026-12-02T01:00:00+01:00'), environment: [
        'RUIAN_DISTRICT' => '3603',
    ]);
    TestApp::run($app, ['command' => 'migrate']);

    $console = new ApplicationTester($app->console());
    $console->run(['command' => 'ruian:sync']);

    // The VDP fixtures hold only okres Jičín, so any other okres is reported by its code.
    expect($console->getStatusCode())
        ->not
        ->toBe(0)
        ->and(preg_replace('/\s+/', replacement: '', subject: $console->getDisplay()))
        ->toContain('Okres3603');
});

it('imports the whole okres again when asked to, then applies the change files since', function (): void {
    $app = sync_app('2026-12-02');
    TestApp::run($app, ['command' => 'ruian:sync']);

    $output = TestApp::run($app, ['command' => 'ruian:sync', '--full-import' => true]);

    // The full import takes the parcels back to the end of November, so the change file
    // counts as in the first run. The monthly run must not leave the data at that day.
    expect($output)
        ->toContain('Okres 3604: 4 obce')
        ->toContain('20261201_ST_ZKSH.xml.zip: 5 parcels added, 13 updated, 1 deleted')
        ->and(ruian_date($app))
        ->toBe('2026-12-01');
});

it('leaves the tiles alone when no change file is new', function (): void {
    $app = sync_app('2026-12-02');
    TestApp::importParcels($app, KOPIDLNO, LIBUN);
    TestApp::run($app, ['command' => 'ruian:sync']);
    $tiles = sync_tile_template($app);

    $output = TestApp::run($app, ['command' => 'ruian:sync']);

    expect($output)->toContain('No parcel changed')->and(sync_tile_template($app))->toBe($tiles);
});

it('keeps the live tiles when a change file touches none of our parcels', function (): void {
    $app = sync_app('2026-12-02');
    // Jičín alone, where the change file of 1 December adds, changes and deletes no parcel.
    TestApp::importParcels($app);
    $tiles = sync_tile_template($app);

    $output = TestApp::run($app, ['command' => 'ruian:sync']);

    expect($output)
        ->toContain('20261201_ST_ZKSH.xml.zip: 0 parcels added, 0 updated, 0 deleted')
        ->toContain('No parcel changed')
        ->and(ruian_date($app))
        ->toBe('2026-12-01')
        ->and(sync_tile_template($app))
        ->toBe($tiles);
});

it('rebuilds the tiles on the next sync when the first build failed', function (): void {
    /** @var SplQueue<true> $failures one entry for each build that is still to fail */
    $failures = new SplQueue();
    $fails = static function () use ($failures): bool {
        if ($failures->isEmpty()) {
            return false;
        }
        $failures->dequeue();

        return true;
    };
    // A module whose listener fails once, as a failing build of the tiles would.
    $flaky = new readonly class($fails) implements Module {
        /**
         * @param Closure(): bool $fails
         */
        public function __construct(
            private Closure $fails,
        ) {}

        public function wire(Container $container): void
        {
            $container->get(ParcelListeners::class)->derive(function (): void {
                if (($this->fails)()) {
                    throw new RuntimeException('The build failed.');
                }
            });
        }

        public function routes(Router $router, Container $container): void {}

        public function commands(Container $container): array
        {
            return [];
        }

        public function migrationsDirectory(): ?string
        {
            return null;
        }
    };
    $app = TestApp::boot(
        modules: [...RegisteredModules::load(), $flaky],
        clock: new FrozenClock('2026-12-02T01:00:00+01:00'),
    );
    TestApp::run($app, ['command' => 'migrate']);
    TestApp::importParcels($app, KOPIDLNO, LIBUN);
    $before = sync_tile_template($app);
    $failures->enqueue(true);

    $console = new ApplicationTester($app->console());
    $console->run(['command' => 'ruian:sync']);
    expect($console->getStatusCode())->not->toBe(0)->and(sync_tile_template($app))->toBe($before);

    $output = TestApp::run($app, ['command' => 'ruian:sync']);

    expect($output)->toContain('tiles are live');
    expect($output)->not->toContain('No parcel changed');
    expect(sync_tile_template($app))->not->toBe($before);
    expect(TestApp::run($app, ['command' => 'ruian:sync']))->toContain('No parcel changed');
});

it('rebuilds the tiles and the links to díly půdních bloků after a change', function (): void {
    $app = sync_app('2026-12-02');
    TestApp::importParcels($app, KOPIDLNO, LIBUN);
    TestApp::importOverlays($app);
    $before = sync_tile_template($app);
    // 170/1 in KÚ Libuň lies on the trvalý travní porost with ID_DPB 14102063 in the
    // attribute table of KÚ Libuň. On 2026-12-01 it gave most of its area to 170/3 and 170/4.
    expect(synced_parcel($app, id: 1_798_907_604)['lpis'] ?? null)->toHaveCount(1);

    TestApp::run($app, ['command' => 'ruian:sync']);

    $after = sync_tile_template($app);
    /** @var array{bounds: list<float>} $new */
    $new = synced_parcel($app, NEW_PARCEL);
    $ids = synced_parcel_ids($app, $after, $new['bounds']);
    expect($after)->not->toBe($before);
    expect($ids)->toContain(NEW_PARCEL);
    expect($ids)->not->toContain(SPLIT_PARCEL);
    expect(synced_parcel($app, id: 1_798_907_604)['lpis'] ?? null)->toBe([]);
    expect(synced_parcel($app, id: 105_391_143_010)['lpis'] ?? null)->toHaveCount(1);
    expect(synced_parcel($app, id: 105_391_144_010)['lpis'] ?? null)->toHaveCount(1);
});

function sync_tile_template(Application $app): string
{
    /** @var array{tiles: list<string>} $tileJson */
    $tileJson = json_body($app->handle(new ServerRequest('GET', '/api/tiles/parcels')));

    return $tileJson['tiles'][0];
}

/**
 * @param list<float> $bounds west, south, east, north in degrees
 * @return list<int> the ids in the z16 tile of the south west corner, with the formula on
 *     https://wiki.openstreetmap.org/wiki/Slippy_map_tilenames
 */
function synced_parcel_ids(Application $app, string $template, array $bounds): array
{
    [$longitude, $latitude] = $bounds;
    $z = 16;
    $x = (int) floor((($longitude + 180) / 360) * (2 ** $z));
    $y = (int) floor(((1 - (log(tan(deg2rad($latitude)) + (1 / cos(deg2rad($latitude)))) / M_PI)) / 2) * (2 ** $z));
    $url = str_replace(['{z}', '{x}', '{y}'], [(string) $z, (string) $x, (string) $y], $template);
    $response = $app->handle(new ServerRequest('GET', $url, ['Accept-Encoding' => 'br']));
    expect($response->getStatusCode())->toBe(200);

    return array_keys(MvtDecoder::decode((string) brotli_uncompress((string) $response->getBody()))['parcels']);
}
