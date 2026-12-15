<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Viagem\Tests\Support\TestApp;

it('answers an unknown API path with a JSON 404', function (): void {
    $response = TestApp::boot()->handle(new ServerRequest('GET', '/api/does-not-exist'));

    expect($response->getStatusCode())
        ->toBe(404)
        ->and($response->getHeaderLine('Content-Type'))
        ->toBe('application/json')
        ->and(json_body($response))
        ->toBe(['error' => 'not_found']);
});

it('answers a known path with a wrong method with a JSON 405', function (): void {
    $response = TestApp::boot()->handle(new ServerRequest('DELETE', '/api/health'));

    expect($response->getStatusCode())->toBe(405)->and(json_body($response))->toBe(['error' => 'method_not_allowed']);
});
