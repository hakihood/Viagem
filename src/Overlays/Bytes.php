<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use UnexpectedValueException;

/**
 * Exact reads from a binary stream.
 */
final class Bytes
{
    /**
     * Reads exactly $length bytes. A stream from a zip returns fewer per call.
     *
     * @param resource $stream
     * @return string the bytes, or '' when $allowEnd and the stream is at its end
     */
    public static function read($stream, int $length, bool $allowEnd = false): string
    {
        $bytes = '';
        while (strlen($bytes) < $length && !feof($stream)) {
            // A zip stream may return just a few kilobytes even for a multi-megabyte ring.
            $bytes .= (string) fread($stream, min(65_536, max(1, $length - strlen($bytes))));
        }
        if (strlen($bytes) !== $length && (!$allowEnd || $bytes !== '')) {
            throw new UnexpectedValueException('The file is cut short.');
        }

        return $bytes;
    }

    /**
     * @return int the first value of the unpack() format at the offset
     */
    public static function integer(string $format, string $bytes, int $offset = 0): int
    {
        $values = unpack($format, $bytes, $offset);
        if ($values === false || !is_int($values[1] ?? null)) {
            throw new UnexpectedValueException('The file is cut short.');
        }

        return $values[1];
    }
}
