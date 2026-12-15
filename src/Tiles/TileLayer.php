<?php

declare(strict_types=1);

namespace Viagem\Tiles;

/**
 * The generator of one tile layer, told in SQL: where the layer has data, whom to credit
 * and what a tile contains. The tile store does everything else.
 */
final readonly class TileLayer
{
    /**
     * @param string $name the layer in tile URLs and inside the tiles
     * @param int $minZoom below it the layer has no tiles
     * @param int $maxZoom above it the browser enlarges tiles of this zoom
     * @param string $extent SELECT of one geometry or box2d in EPSG:3857 around all data of the layer
     * @param string $attribution SELECT of one text, the credit the licence of the data asks for
     * @param string $features SELECT of the features in one tile. It returns a bigint "id" and
     *     a geometry "geom" in tile coordinates. Features that no style draws, such as points
     *     for what is too small for the grid, have no id and end up in the vector layer
     *     "<name>_points", which costs the browser nothing. Every other column becomes an
     *     attribute that anyone can read. The tile comes from the one row relation "tile" with
     *     the columns z, extent and buffer (the arguments of ST_AsMVTGeom, which change with
     *     the zoom), envelope (the tile in EPSG:3857) and buffered (the same with a margin of
     *     buffer units)
     * @param non-empty-array<int, int> $extents the grid of the tiles, coordinates run from 0 to
     *     the extent. Keyed by the zoom from which the extent applies, starting with 0. A coarser
     *     grid makes lighter tiles
     *
     * @mago-expect lint:excessive-parameter-list a plain record, always built with named arguments
     */
    public function __construct(
        public string $name,
        public int $minZoom,
        public int $maxZoom,
        public string $extent,
        public string $attribution,
        public string $features,
        public array $extents = [0 => 4_096],
    ) {}
}
