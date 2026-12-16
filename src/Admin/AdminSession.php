<?php

declare(strict_types=1);

namespace Viagem\Admin;

use LogicException;
use Psr\Http\Message\ServerRequestInterface;
use SensitiveParameter;

/**
 * A logged in admin.
 */
final readonly class AdminSession
{
    public function __construct(
        #[SensitiveParameter]
        public string $token,
        public string $username,
        #[SensitiveParameter]
        public string $csrfToken,
    ) {}

    /**
     * For handlers behind AdminOnly.
     */
    public static function of(ServerRequestInterface $request): self
    {
        $session = $request->getAttribute('admin');

        return $session instanceof self ? $session : throw new LogicException('The route is not behind AdminOnly.');
    }
}
