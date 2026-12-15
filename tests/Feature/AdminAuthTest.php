<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Kernel\Application;
use Viagem\Tests\Support\FrozenClock;
use Viagem\Tests\Support\TestApp;
use Viagem\Tests\Support\TestDatabase;

const DEMO = ['APP_DEMO' => '1'];

const PRODUCTION = ['APP_DEMO' => '0'];

/**
 * @param array<string, string> $environment
 */
function migrated_app(array $environment): Application
{
    $app = TestApp::boot(environment: $environment);
    TestApp::run($app, ['command' => 'migrate']);

    return $app;
}

function create_admin(Application $app, string $username, #[SensitiveParameter] string $password): ApplicationTester
{
    $console = new ApplicationTester($app->console());
    $console->setInputs([$password, $password]);
    $console->run(['command' => 'admin:create-user', 'username' => $username]);

    return $console;
}

it('shows the demo credentials and lets them in, in demo mode', function (): void {
    $app = migrated_app(DEMO);

    expect(session_state($app))->toBe([
        'username' => null,
        'csrfToken' => null,
        // @mago-expect lint:no-literal-password
        'demoCredentials' => ['username' => 'admin', 'password' => 'admin'],
    ]);

    $login = log_in($app, 'admin', 'admin');
    $session = admin_session($login);

    expect(session_state($app, $session['cookie']))->toMatchArray([
        'username' => 'admin',
        'csrfToken' => $session['csrf'],
    ]);
});

it('neither shows nor accepts the demo credentials outside demo mode', function (): void {
    $app = migrated_app(PRODUCTION);

    expect(session_state($app)['demoCredentials'])->toBeNull();
    expect(log_in($app, 'admin', 'admin')->getStatusCode())->toBe(401);
});

it('removes the demo account and its sessions once demo mode is off', function (): void {
    $demo = migrated_app(DEMO);
    $session = admin_session(log_in($demo, 'admin', 'admin'));

    $production = TestApp::boot(environment: PRODUCTION);

    expect(session_state($production, $session['cookie'])['username'])->toBeNull();
    expect(log_in($production, 'admin', 'admin')->getStatusCode())->toBe(401);
});

it('sets a session cookie that scripts cannot read and that stays on this site', function (): void {
    $app = migrated_app(DEMO);

    $cookie = log_in($app, 'admin', 'admin')->getHeaderLine('Set-Cookie');

    expect($cookie)
        ->toMatch('~^viagem_admin=[0-9a-f]{64}; ~')
        ->toContain('; Path=/api')
        ->toContain('; HttpOnly')
        ->toContain('; SameSite=Strict');
});

it('creates an admin account from the console, hashed with Argon2id', function (): void {
    $app = migrated_app(PRODUCTION);

    $console = create_admin($app, 'spravce', 'správné heslo z testu');

    expect($console->getStatusCode())->toBe(0, $console->getDisplay());
    expect(log_in($app, 'spravce', 'jiné heslo')->getStatusCode())->toBe(401);
    $session = admin_session(log_in($app, 'spravce', 'správné heslo z testu'));
    expect(session_state($app, $session['cookie'])['username'])->toBe('spravce');

    $hash = TestDatabase::connect()->prepare('SELECT password_hash FROM admin_user');
    $hash->execute();
    expect($hash->fetchColumn())->toStartWith('$argon2id$');
});

it('refuses to create an account that already exists', function (): void {
    $app = migrated_app(PRODUCTION);
    create_admin($app, 'spravce', 'správné heslo z testu');

    $console = create_admin($app, 'spravce', 'jiné heslo z testu');

    expect($console->getStatusCode())->toBe(1);
    expect(log_in($app, 'spravce', 'jiné heslo z testu')->getStatusCode())->toBe(401);
});

it('logs out only with the CSRF token of the session', function (): void {
    $app = migrated_app(DEMO);
    $session = admin_session(log_in($app, 'admin', 'admin'));

    $forged = admin_request($app, 'POST', '/api/admin/logout', session: ['cookie' => $session['cookie']]);
    expect($forged->getStatusCode())->toBe(403);
    expect(session_state($app, $session['cookie'])['username'])->toBe('admin');

    $logout = admin_request($app, 'POST', '/api/admin/logout', session: $session);
    expect($logout->getStatusCode())->toBe(204);
    expect($logout->getHeaderLine('Set-Cookie'))->toContain('Max-Age=0');
    expect(session_state($app, $session['cookie'])['username'])->toBeNull();
});

it('takes a login only as JSON, so a form on another site cannot log someone in', function (): void {
    $app = migrated_app(DEMO);

    $response = $app->handle(
        new ServerRequest(
            'POST',
            '/api/admin/login',
            ['Content-Type' => 'application/x-www-form-urlencoded'],
            'username=admin&password=admin',
        ),
    );

    expect($response->getStatusCode())->toBe(415);
});

it('ends a session 12 hours after the login', function (): void {
    $clock = new FrozenClock('2026-12-15T08:00:00+01:00');
    $app = TestApp::boot(clock: $clock, environment: DEMO);
    TestApp::run($app, ['command' => 'migrate']);
    $session = admin_session(log_in($app, 'admin', 'admin'));

    $clock->set('2026-12-15T19:59:59+01:00');
    expect(session_state($app, $session['cookie'])['username'])->toBe('admin');
    $clock->set('2026-12-15T20:00:00+01:00');
    expect(session_state($app, $session['cookie'])['username'])->toBeNull();
});
