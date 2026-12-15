<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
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
