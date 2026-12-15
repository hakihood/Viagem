<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use Generator;

/**
 * Reads the attribute table of a shapefile, a dBASE III file (.dbf).
 */
final class Dbf
{
    /**
     * @param resource $stream the .dbf file, read once from its start
     * @param string $encoding of the text values for iconv, as named in the .cpg file or known from the source
     * @return Generator<int, array<string, string>> trimmed values by field name, in UTF-8,
     *     by record index from 0, the same index as in the .shp file
     */
    public static function rows($stream, string $encoding): Generator
    {
        $header = Bytes::read($stream, length: 32);
        $count = Bytes::integer('V', $header, offset: 4);
        $headerLength = Bytes::integer('v', $header, offset: 8);
        $rowLength = Bytes::integer('v', $header, offset: 10);

        $fields = [];
        $descriptors = Bytes::read($stream, $headerLength - 32);
        for ($offset = 0; $descriptors[$offset] !== "\r"; $offset += 32) {
            $fields[rtrim(substr($descriptors, $offset, length: 11), "\0")] = ord($descriptors[$offset + 16]);
        }

        for ($index = 0; $index < $count; $index++) {
            $row = Bytes::read($stream, $rowLength);
            // The first byte flags a deleted row. It still pairs with its shape by index.
            $position = 1;
            $values = [];
            foreach ($fields as $name => $length) {
                $value = trim(substr($row, $position, $length));
                $values[$name] = $encoding === 'UTF-8' ? $value : (string) iconv($encoding, 'UTF-8', $value);
                $position += $length;
            }

            yield $index => $values;
        }
    }
}
