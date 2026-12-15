<?php

declare(strict_types=1);

namespace Viagem\Tests\Support;

use DateTimeImmutable;
use Override;
use Viagem\Kernel\Clock;

/**
 * A clock that stands still until a test moves it.
 */
final class FrozenClock implements Clock
{
    private DateTimeImmutable $now;

    public function __construct(string $now)
    {
        $this->now = new DateTimeImmutable($now);
    }

    public function set(string $now): void
    {
        $this->now = new DateTimeImmutable($now);
    }

    #[Override]
    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
