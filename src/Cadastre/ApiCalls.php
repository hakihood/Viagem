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
     * @param string|null $madeAt when $made was read, which is the time of the call of the API for an
     *     answer kept up to 24 hours
     */
    public function __construct(
        public ?int $made = null,
        public ?int $limit = null,
        public ?string $madeAt = null,
    ) {}
}
