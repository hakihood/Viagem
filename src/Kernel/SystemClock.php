<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use DateTimeImmutable;
use Override;

final class SystemClock implements Clock
{
    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
