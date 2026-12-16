<?php

declare(strict_types=1);

namespace Viagem\Tests\Support;

use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Kernel\Application;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Module;
use Viagem\Kernel\RegisteredModules;

/**
 * Boots the real composition root for in process HTTP and console tests.
 */
final class TestApp
{
    /** Jičín, 289 real parcels, see tests/Fixtures/ruian/make-excerpt.php. */
    public const int MUNICIPALITY = 572_659;

    /** Veliš, a second and much smaller excerpt. */
    public const int OTHER_MUNICIPALITY = 573_728;

    /** Where tests let the app keep the files it serves as they are, such as the basemap. */
    public const string MAP_DATA_DIRECTORY = '/tmp/viagem-test-map-data';

    /**
     * @param list<Module>|null $modules the registered modules, by default those in config/modules.php
     * @param array<string, string> $environment variables to set on top of the real environment
     */
    public static function boot(?array $modules = null, ?Clock $clock = null, array $environment = []): Application
    {
        $environment = [
            ...getenv(),
            'RUIAN_SOURCE' => __DIR__ . '/../Fixtures/ruian',
            'LPIS_SOURCE' => __DIR__ . '/../Fixtures/lpis',
            'Q100_SOURCE' => __DIR__ . '/../Fixtures/q100',
            'PROTECTED_AREAS_SOURCE' => __DIR__ . '/../Fixtures/aopk',
            'VDP_SOURCE' => __DIR__ . '/../Fixtures/vdp',
            'BASEMAP_SOURCE' => __DIR__ . '/../Fixtures/protomaps/basemap-20261214-jicin.pmtiles',
            'TERRAIN_SOURCE' => __DIR__ . '/../Fixtures/mapterhorn',
            'MAP_DATA_DIRECTORY' => self::MAP_DATA_DIRECTORY,
            // A real key in the environment is for the live contract test only, see CadastreLookupTest.
            'CADASTRE_API_KEY' => '',
            ...$environment,
        ];

        return Application::boot($environment, $modules ?? RegisteredModules::load(), $clock);
    }

    /**
     * Boots the app on a migrated database with the RÚIAN excerpt imported and its tiles live.
     *
     * @param array<string, string> $environment variables to set on top of the real environment
     */
    public static function bootWithParcels(?Clock $clock = null, array $environment = []): Application
    {
        $app = self::boot(clock: $clock, environment: $environment);
        self::run($app, ['command' => 'migrate']);
        self::importParcels($app);

        return $app;
    }

    public static function importParcels(Application $app, int ...$municipalities): string
    {
        return self::run($app, [
            'command' => 'ruian:import',
            '--municipality' => array_map(
                strval(...),
                $municipalities === [] ? [self::MUNICIPALITY] : array_values($municipalities),
            ),
            '--date' => '2026-11-30',
        ]);
    }

    /**
     * Imports the overlays from their fixtures over the imported parcels.
     */
    public static function importOverlays(Application $app): string
    {
        return self::run($app, ['command' => 'overlays:import', '--lpis-date' => '2026-12-12']);
    }

    /**
     * Runs a console command that must succeed and returns its output.
     *
     * @param array<string, string|bool|list<string>> $input
     */
    public static function run(Application $app, array $input): string
    {
        $console = new ApplicationTester($app->console());
        $console->run($input, ['capture_stderr_separately' => false]);
        expect($console->getStatusCode())->toBe(0, $console->getDisplay());

        return $console->getDisplay();
    }
}
