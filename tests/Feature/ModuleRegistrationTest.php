<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Platform\PlatformModule;
use Viagem\Tests\Support\LaterProbeModule\LaterProbeModule;
use Viagem\Tests\Support\ProbeModule\ProbeModule;
use Viagem\Tests\Support\TestApp;

it('plugs in a module with its routes and migrations by registering it', function (): void {
    $app = TestApp::boot([new PlatformModule(), new ProbeModule(), new LaterProbeModule()]);
    new ApplicationTester($app->console())->run(['command' => 'migrate']);

    $response = $app->handle(new ServerRequest('GET', '/api/probe'));

    expect($response->getStatusCode())
        ->toBe(200)
        ->and(json_body($response))
        ->toBe(['labels' => ['probe']]);
});

it('keeps the routes of unregistered modules out of the app', function (): void {
    $response = TestApp::boot()->handle(new ServerRequest('GET', '/api/probe'));

    expect($response->getStatusCode())->toBe(404);
});
