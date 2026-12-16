<?php

declare(strict_types=1);

use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Platform\PlatformModule;
use Viagem\Ruian\RuianStore;
use Viagem\Tests\Support\LaterProbeModule\LaterProbeModule;
use Viagem\Tests\Support\ProbeModule\ProbeModule;
use Viagem\Tests\Support\TestApp;
use Viagem\Tests\Support\TestDatabase;

function migrate(ApplicationTester $console): string
{
    $console->run(['command' => 'migrate']);
    expect($console->getStatusCode())->toBe(0);

    return $console->getDisplay();
}

it('applies the migrations of the registered modules', function (): void {
    $output = migrate(new ApplicationTester(TestApp::boot()->console()));

    expect($output)->toContain('20261215000000_enable_postgis');
});

it('applies migrations of all modules in timestamp order, not module order', function (): void {
    // LaterProbeModule is registered first, but its migration depends on ProbeModule's first one.
    $app = TestApp::boot([new PlatformModule(), new LaterProbeModule(), new ProbeModule()]);

    $output = migrate(new ApplicationTester($app->console()));

    expect($output)->toMatch(
        '/20261215100000_create_probe_table.*20261215100001_add_probe_label.*20261215100002_insert_probe_row/s',
    );
});

it('applies each migration only once', function (): void {
    $app = TestApp::boot([new PlatformModule(), new ProbeModule(), new LaterProbeModule()]);
    migrate(new ApplicationTester($app->console()));

    $output = migrate(new ApplicationTester($app->console()));

    expect($output)->not->toContain('20261215')->and($output)->toContain('Database is up to date.');
});

it('migrates while an import holds its lock', function (): void {
    // Without its own lock, migrate would wait for the import. The timeout fails the test instead.
    putenv('PGOPTIONS=-c lock_timeout=5s');
    try {
        $output = new RuianStore(TestDatabase::connect())->exclusively(static fn(): string => migrate(
            new ApplicationTester(TestApp::boot()->console()),
        ));
    } finally {
        putenv('PGOPTIONS');
    }

    expect($output)->toContain('20261215000000_enable_postgis');
});
