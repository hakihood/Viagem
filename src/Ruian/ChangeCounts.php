<?php

declare(strict_types=1);

namespace Viagem\Ruian;

/**
 * How many imported parcels one change file touched.
 */
final readonly class ChangeCounts
{
    public function __construct(
        public int $added,
        public int $updated,
        public int $deleted,
    ) {}

    public function any(): bool
    {
        return ($this->added + $this->updated + $this->deleted) > 0;
    }
}
