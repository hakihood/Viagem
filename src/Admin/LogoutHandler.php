<?php

declare(strict_types=1);

namespace Viagem\Admin;

use Nyholm\Psr7\Response;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * POST /api/admin/logout, behind AdminOnly.
 */
final readonly class LogoutHandler implements RequestHandlerInterface
{
    public function __construct(
        private AdminSessions $sessions,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $session = $request->getAttribute('admin');
        if ($session instanceof AdminSession) {
            $this->sessions->end($session->token);
        }

        return SessionCookie::clear(new Response(204), $request);
    }
}
