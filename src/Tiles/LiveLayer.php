<?php

declare(strict_types=1);

namespace Viagem\Tiles;

/**
 * A layer as it is in the live data version.
 */
final readonly class LiveLayer
{
    /**
     * @param array{float, float, float, float} $bounds west, south, east and north in degrees
     */
    public function __construct(
        public string $version,
        public string $attribution,
        public array $bounds,
    ) {}
}
