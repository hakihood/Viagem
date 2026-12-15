<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Viagem\Kernel\Application;

/*
 * Requests of a logged in admin. The session travels in a cookie, the CSRF token in a header.
 */

/**
 * @param array<mixed>|null $body
 * @param array{cookie?: string, csrf?: string} $session what the browser sends along: the cookie and the CSRF header
 */
function admin_request(
    Application $app,
    string $method,
    string $path,
    ?array $body = null,
    #[SensitiveParameter]
    array $session = [],
): ResponseInterface {
    $request = new ServerRequest(
        $method,
        $path,
        ['Content-Type' => 'application/json'],
        $body === null ? null : json_encode($body, JSON_THROW_ON_ERROR),
    );
    if (array_key_exists('cookie', $session)) {
        [$name, $value] = explode('=', $session['cookie'], limit: 2);
        $request = $request->withHeader('Cookie', $session['cookie'])->withCookieParams([$name => $value]);
    }
    if (array_key_exists('csrf', $session)) {
        $request = $request->withHeader('X-CSRF-Token', $session['csrf']);
    }

    return $app->handle($request);
}

function log_in(Application $app, string $username, #[SensitiveParameter] string $password): ResponseInterface
{
    return admin_request($app, 'POST', '/api/admin/login', ['username' => $username, 'password' => $password]);
}

/**
 * @return array{cookie: string, csrf: string} the session cookie as a browser sends it back, and the CSRF token
 */
function admin_session(ResponseInterface $login): array
{
    expect($login->getStatusCode())->toBe(200);
    /** @var array{csrfToken: string} $body */
    $body = json_body($login);
    $cookie = explode(';', $login->getHeaderLine('Set-Cookie'))[0];

    return ['cookie' => $cookie, 'csrf' => $body['csrfToken']];
}

/**
 * @return array<mixed>
 */
function session_state(Application $app, ?string $cookie = null): array
{
    $response = admin_request(
        $app,
        'GET',
        '/api/admin/session',
        session: $cookie === null ? [] : ['cookie' => $cookie],
    );
    expect($response->getStatusCode())->toBe(200);
    /** @var array<mixed> $state */
    $state = json_body($response);

    return $state;
}

/**
 * Logs in with the demo account, which exists when the app runs with APP_DEMO=1.
 *
 * @return array{cookie: string, csrf: string}
 */
function demo_admin(Application $app): array
{
    return admin_session(log_in($app, 'admin', 'admin'));
}
