<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use DateTimeImmutable;

/**
 * The current time. Services ask the clock instead of calling time(), so tests can
 * move it, for example to check a retention period.
 */
interface Clock
{
    public function now(): DateTimeImmutable;
}
