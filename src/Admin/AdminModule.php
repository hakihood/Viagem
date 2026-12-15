<?php

declare(strict_types=1);

namespace Viagem\Admin;

use League\Route\Router;
use Override;
use PDO;
use Psr\Http\Message\ServerRequestInterface;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Container;
use Viagem\Kernel\Environment;
use Viagem\Kernel\LazyHandler;
use Viagem\Kernel\Module;

/**
 * Admin auth: one admin role, login with a username and a password, server side
 * sessions and CSRF protection. Other modules put their admin routes behind AdminOnly.
 */
final class AdminModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->set(AdminAccounts::class, static function (Container $c): AdminAccounts {
            $accounts = new AdminAccounts($c->get(PDO::class));
            // The demo account follows the mode the app runs in, once per process.
            $accounts->syncDemoAccount(self::demo($c));

            return $accounts;
        });
        $container->set(AdminSessions::class, static function (Container $c): AdminSessions {
            // Sessions of a removed demo account must end before any session is read.
            $c->get(AdminAccounts::class);

            return new AdminSessions($c->get(PDO::class), $c->get(Clock::class));
        });
        $container->set(
            LoginHandler::class,
            static fn(Container $c): LoginHandler => new LoginHandler(
                $c->get(AdminAccounts::class),
                $c->get(AdminSessions::class),
            ),
        );
        $container->set(
            LogoutHandler::class,
            static fn(Container $c): LogoutHandler => new LogoutHandler($c->get(AdminSessions::class)),
        );
        $container->set(
            SessionHandler::class,
            static fn(Container $c): SessionHandler => new SessionHandler($c, self::demo($c)),
        );
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->get('/api/admin/session', new LazyHandler($container, SessionHandler::class));
        $router->post('/api/admin/login', new LazyHandler($container, LoginHandler::class));
        $router->post('/api/admin/logout', new AdminOnly($container, LogoutHandler::class));
    }

    #[Override]
    public function commands(Container $container): array
    {
        return [new CreateUserCommand(static fn(): AdminAccounts => $container->get(AdminAccounts::class))];
    }

    #[Override]
    public function migrationsDirectory(): string
    {
        return __DIR__ . '/migrations';
    }

    /**
     * @return AdminSession|null the session the request's cookie belongs to
     */
    public static function session(Container $container, ServerRequestInterface $request): ?AdminSession
    {
        $token = SessionCookie::read($request);

        return $token === null ? null : $container->get(AdminSessions::class)->find($token);
    }

    /**
     * Demo mode is on with APP_DEMO=1, as in the default Compose setup, and off otherwise.
     */
    private static function demo(Container $container): bool
    {
        return $container->get(Environment::class)->get('APP_DEMO', '0') === '1';
    }
}
