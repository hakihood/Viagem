<?php

declare(strict_types=1);

namespace Viagem\Admin;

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
}
