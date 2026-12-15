<?php

declare(strict_types=1);

namespace Viagem\Tiles;

/**
 * One tile of one layer to generate.
 */
final readonly class TileJob
{
    public function __construct(
        public TileLayer $layer,
        public TileId $tile,
    ) {}
}
