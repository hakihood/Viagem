<?php

declare(strict_types=1);

use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Platform\PlatformModule;
use Viagem\Tests\Support\LaterProbeModule\LaterProbeModule;
use Viagem\Tests\Support\ProbeModule\ProbeModule;
use Viagem\Tests\Support\TestApp;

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
