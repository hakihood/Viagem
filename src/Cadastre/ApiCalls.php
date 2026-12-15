<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

/**
 * How many calls of the daily limit the API key has used.
 */
final readonly class ApiCalls
{
    /**
     * @param int|null $made calls in the current period, as the last answer stated (provedenoVolani)
     * @param int|null $limit calls allowed per period, from AplikacniSluzby/StavUctu (limitVolani)
     */
    public function __construct(
        public ?int $made = null,
        public ?int $limit = null,
    ) {}
}
