<?php

declare(strict_types=1);

namespace Viagem\Admin;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Container;
use Viagem\Kernel\Json;

/**
 * GET /api/admin/session: who is logged in, the CSRF token for their requests, and in
 * demo mode the demo credentials for the login form.
 */
final readonly class SessionHandler implements RequestHandlerInterface
{
    public function __construct(
        private Container $container,
        private bool $demo,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $session = AdminModule::session($this->container, $request);

        return Json::response([
            'username' => $session?->username,
            'csrfToken' => $session?->csrfToken,
            'demoCredentials' => $this->demo
                ? ['username' => AdminAccounts::DEMO_USERNAME, 'password' => AdminAccounts::DEMO_PASSWORD]
                : null,
        ]);
    }
}
