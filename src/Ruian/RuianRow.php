<?php

declare(strict_types=1);

namespace Viagem\Ruian;

/**
 * One row to import, its values in the order of RuianTable::columns().
 */
final readonly class RuianRow
{
    /**
     * @param list<string|int|null> $values
     */
    public function __construct(
        public RuianTable $table,
        public array $values,
    ) {}
}
