<?php

declare(strict_types=1);

namespace Viagem\Tiles;

/**
 * The address of one tile in the web mercator tile pyramid.
 */
final readonly class TileId
{
    private const int DEEPEST_ZOOM = 22;

    public function __construct(
        public int $z,
        public int $x,
        public int $y,
    ) {}

    /**
     * @return self|null null when the pyramid has no such tile
     */
    public static function tryFrom(int $z, int $x, int $y): ?self
    {
        $size = 2 ** min($z, self::DEEPEST_ZOOM);

        return $z >= 0 && $z <= self::DEEPEST_ZOOM && $x >= 0 && $x < $size && $y >= 0 && $y < $size
            ? new self($z, $x, $y)
            : null;
    }
}
