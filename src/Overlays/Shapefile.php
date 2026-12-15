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
            $content = Bytes::read($stream, 2 * Bytes::integer('N', $recordHeader, offset: 4));
            yield $index++ => self::polygon($content, $box);
        }
    }

    /**
     * @param array{float, float, float, float}|null $box
     */
    private static function polygon(string $content, ?array $box): ?string
    {
        $type = Bytes::integer('V', $content);
        if (!in_array($type, self::SHAPE_TYPES, strict: true)) {
            throw new UnexpectedValueException(sprintf('Shape type %d is not a polygon.', $type));
        }
        if ($type === 0) {
            return null;
        }

        // Type, bounding box, number of parts and of points, then where each part starts.
        $parts = Bytes::integer('V', $content, offset: 36);
        $points = Bytes::integer('V', $content, offset: 40);
        /** @var list<int> $starts */
        $starts = [...array_values((array) unpack(sprintf('V%d', $parts), $content, offset: 44)), $points];
        $coordinates = 44 + (4 * $parts);

        $lines = [];
        for ($part = 0; $part < $parts; $part++) {
            $count = $starts[$part + 1] - $starts[$part];
            $bytes = substr($content, $coordinates + (16 * $starts[$part]), 16 * $count);
            if ($box === null || self::meets($bytes, $box)) {
                // A WKB LineString in little endian. Its points are stored the same way.
                $lines[] = pack('CVV', 1, 2, $count) . $bytes;
            }
        }

        return $lines === [] ? null : pack('CVV', 1, 5, count($lines)) . implode('', $lines);
    }

    /**
     * @param string $bytes x and y of each point as little endian doubles
     * @param array{float, float, float, float} $box
     */
    private static function meets(string $bytes, array $box): bool
    {
        /** @var list<float> $values */
        $values = array_values((array) unpack(sprintf('e%d', intdiv(strlen($bytes), 8)), $bytes));
        [$xMin, $yMin, $xMax, $yMax] = [INF, INF, -INF, -INF];
        for ($i = 0; ($i + 1) < count($values); $i += 2) {
            $xMin = min($xMin, $values[$i]);
            $xMax = max($xMax, $values[$i]);
            $yMin = min($yMin, $values[$i + 1]);
            $yMax = max($yMax, $values[$i + 1]);
        }

        return $xMin <= $box[2] && $xMax >= $box[0] && $yMin <= $box[3] && $yMax >= $box[1];
    }
}
