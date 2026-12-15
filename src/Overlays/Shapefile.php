<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use Generator;
use UnexpectedValueException;

/**
 * Reads the polygons of an ESRI shapefile (.shp), as described in the ESRI Shapefile
 * Technical Description of July 1998. Only polygon files are supported, with or without
 * Z and M values, which are ignored.
 */
final class Shapefile
{
    private const int FILE_CODE = 9_994;

    /** Null, Polygon, PolygonZ and PolygonM */
    private const array SHAPE_TYPES = [0, 5, 15, 25];

    /**
     * Yields the rings of each polygon as the WKB of a MultiLineString with the original
     * coordinates. PostGIS turns it into the polygon with ST_BuildArea, which tells outer
     * rings from holes by their nesting.
     *
     * @param resource $stream the .shp file, read once from its start, so a stream from a zip works
     * @param array{float, float, float, float}|null $box only rings whose bounding box meets
     *     this box (x min, y min, x max, y max), so a national file can be cut to a region
     * @return Generator<int, string|null> by record index, from 0; null for a null shape or
     *     when no ring meets the box
     */
    public static function rings($stream, ?array $box = null): Generator
    {
        if (Bytes::integer('N', Bytes::read($stream, length: 100)) !== self::FILE_CODE) {
            throw new UnexpectedValueException('This is not a shapefile.');
        }

        $index = 0;
        while (($recordHeader = Bytes::read($stream, length: 8, allowEnd: true)) !== '') {
            $length = 2 * Bytes::integer('N', $recordHeader, offset: 4);
            yield $index++ => self::polygon($stream, $length, $box);
        }
    }

    /**
     * @param resource $stream
     * @param array{float, float, float, float}|null $box
     */
    private static function polygon($stream, int $length, ?array $box): ?string
    {
        $type = Bytes::integer('V', Bytes::read($stream, length: 4));
        if (!in_array($type, self::SHAPE_TYPES, strict: true)) {
            throw new UnexpectedValueException(sprintf('Shape type %d is not a polygon.', $type));
        }
        if ($type === 0) {
            return null;
        }

        // A single national Q100 record can exceed 60 MB. Read its rings separately.
        // After the type come the bounding box, number of parts and number of points.
        $header = Bytes::read($stream, length: 40);
        $parts = Bytes::integer('V', $header, offset: 32);
        $points = Bytes::integer('V', $header, offset: 36);
        $trailing = $length - 44 - (4 * $parts) - (16 * $points);
        if ($trailing < 0) {
            throw new UnexpectedValueException('The polygon is cut short.');
        }
        /** @var list<int> $starts */
        $starts = [...array_values((array) unpack(sprintf('V%d', $parts), Bytes::read($stream, 4 * $parts))), $points];

        $lines = [];
        for ($part = 0; $part < $parts; $part++) {
            $count = $starts[$part + 1] - $starts[$part];
            $bytes = Bytes::read($stream, 16 * $count);
            if ($box === null || self::meets($bytes, $box)) {
                // A WKB LineString in little endian. Its points are stored the same way.
                $lines[] = pack('CVV', 1, 2, $count) . $bytes;
            }
            unset($bytes);
        }
        // PolygonZ and PolygonM may carry height and measure arrays after the coordinates.
        while ($trailing > 0) {
            $chunk = min($trailing, 65_536);
            Bytes::read($stream, $chunk);
            $trailing -= $chunk;
        }

        return $lines === [] ? null : pack('CVV', 1, 5, count($lines)) . implode('', $lines);
    }

    /**
     * @param string $bytes x and y of each point as little endian doubles
     * @param array{float, float, float, float} $box
     */
    private static function meets(string $bytes, array $box): bool
    {
        [$xMin, $yMin, $xMax, $yMax] = [INF, INF, -INF, -INF];
        // Unpacking a whole ring into a PHP array can exhaust the app's 128 MB.
        for ($offset = 0; $offset < strlen($bytes); $offset += 65_536) {
            $chunk = min(65_536, strlen($bytes) - $offset);
            /** @var array<int, float> $values */
            $values = unpack(sprintf('e%d', intdiv($chunk, 8)), $bytes, $offset);
            for ($i = 1; $i < count($values); $i += 2) {
                $xMin = min($xMin, $values[$i]);
                $xMax = max($xMax, $values[$i]);
                $yMin = min($yMin, $values[$i + 1]);
                $yMax = max($yMax, $values[$i + 1]);
            }
        }

        return $xMin <= $box[2] && $xMax >= $box[0] && $yMin <= $box[3] && $yMax >= $box[1];
    }
}
