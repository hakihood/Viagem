<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Viagem\Kernel\Application;
use Viagem\Kernel\RegisteredModules;
use Viagem\Tests\Support\TestApp;

it('reports that the app and its database are healthy', function (): void {
    $response = TestApp::boot()->handle(new ServerRequest('GET', '/api/health'));

    expect($response->getStatusCode())
        ->toBe(200)
        ->and($response->getHeaderLine('Content-Type'))
        ->toBe('application/json')
        ->and(json_body($response))
        ->toBe([
            'status' => 'ok',
            'database' => 'ok',
        ]);
});

it('reports an unreachable database as unavailable instead of failing to boot', function (): void {
    $environment = [...getenv(), 'DB_HOST' => 'unreachable.invalid'];

    $response = Application::boot($environment, RegisteredModules::load())->handle(new ServerRequest(
        'GET',
        '/api/health',
    ));

    expect($response->getStatusCode())
        ->toBe(503)
        ->and(json_body($response))
        ->toBe(['status' => 'unavailable', 'database' => 'unreachable']);
});
