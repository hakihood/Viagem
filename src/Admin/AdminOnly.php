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
 * A route target for the admin only. It lets a request through with a valid session,
 * and a request that changes something only with the session's CSRF token in the
 * X-CSRF-Token header. The handler finds the session in the request attribute "admin".
 */
final readonly class AdminOnly implements RequestHandlerInterface
{
    private const array SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    /**
     * @param class-string<RequestHandlerInterface> $handler
     */
    public function __construct(
        private Container $container,
        private string $handler,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $session = AdminModule::session($this->container, $request);
        if (!$session instanceof AdminSession) {
            return Json::response(['error' => 'unauthorized'], 401);
        }

        if (
            !in_array($request->getMethod(), self::SAFE_METHODS, strict: true)
            && !hash_equals($session->csrfToken, $request->getHeaderLine('X-CSRF-Token'))
        ) {
            return Json::response(['error' => 'csrf'], 403);
        }

        return $this->container->get($this->handler)->handle($request->withAttribute('admin', $session));
    }
}
