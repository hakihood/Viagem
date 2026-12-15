<?php

declare(strict_types=1);

namespace Viagem\Admin;

use DateInterval;
use DateTimeImmutable;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * POST /api/admin/login with a username and a password. Only JSON is taken, which a
 * form on another site cannot send, so nobody is logged in without knowing it.
 */
final readonly class LoginHandler implements RequestHandlerInterface
{
    public function __construct(
        private AdminAccounts $accounts,
        private AdminSessions $sessions,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (!str_starts_with($request->getHeaderLine('Content-Type'), 'application/json')) {
            return Json::response(['error' => 'unsupported_media_type'], 415);
        }

        $body = Json::body($request) ?? [];
        $username = $body['username'] ?? null;
        $password = $body['password'] ?? null;
        $userId = is_string($username) && is_string($password)
            ? $this->accounts->authenticate($username, $password)
            : null;
        if ($userId === null) {
            return Json::response(['error' => 'invalid_credentials'], 401);
        }

        $token = $this->sessions->start($userId);
        $session = $this->sessions->find($token);
        if (!$session instanceof AdminSession) {
            return Json::response(['error' => 'invalid_credentials'], 401);
        }

        $lifetime = new DateTimeImmutable('@0')->add(new DateInterval(AdminSessions::LIFETIME))->getTimestamp();
        $response = Json::response(['username' => $session->username, 'csrfToken' => $session->csrfToken]);

        return SessionCookie::set($response, $request, $token, $lifetime);
    }
}
