<?php

declare(strict_types=1);

/**
 * Reads the bounds from the header of a PMTiles archive, as the specification describes it:
 * https://github.com/protomaps/PMTiles/blob/main/spec/v3/spec.md#3-header
 *
 * @return array{float, float, float, float} west, south, east and north in degrees
 */
function pmtiles_bounds(string $path): array
{
    $header = (string) file_get_contents($path, length: 127);
    expect(substr($header, offset: 0, length: 7))->toBe('PMTiles')->and(ord($header[7]))->toBe(3);
    /** @var array{1: int, 2: int, 3: int, 4: int} $bounds */
    $bounds = unpack('l4', $header, offset: 102);

    return [$bounds[1] / 1e7, $bounds[2] / 1e7, $bounds[3] / 1e7, $bounds[4] / 1e7];
}
