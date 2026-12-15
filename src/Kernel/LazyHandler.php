<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * A route target that takes its handler from the container on the first request,
 * so booting the app never builds handlers or opens a database connection.
 */
final readonly class LazyHandler implements RequestHandlerInterface
{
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
        return $this->container->get($this->handler)->handle($request);
    }
}
