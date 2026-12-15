<?php

declare(strict_types=1);

use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Kernel\Application;
use Viagem\Kernel\RegisteredModules;

it('builds and lists the console without connecting to the database', function (): void {
    $environment = [...getenv(), 'DB_HOST' => 'unreachable.invalid'];

    $console = new ApplicationTester(Application::boot($environment, RegisteredModules::load())->console());
    $console->run(['command' => 'list']);

    expect($console->getStatusCode())->toBe(0)->and($console->getDisplay())->toContain('migrate');
});
