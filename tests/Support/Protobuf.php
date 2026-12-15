<?php

declare(strict_types=1);

namespace Viagem\Tests\Support;

use UnexpectedValueException;

/**
 * Reads the protobuf wire format, as far as vector tiles use it:
 * https://protobuf.dev/programming-guides/encoding/
 */
final class Protobuf
{
    private int $offset = 0;

    private function __construct(
        private readonly string $bytes,
    ) {}

    /**
     * Fixed size values are read as the floating point numbers vector tiles keep in them.
     *
     * @return list<array{int, string|int|float}> field number and value of each field
     */
    public static function fields(string $bytes): array
    {
        $reader = new self($bytes);
        $fields = [];
        while ($reader->offset < strlen($bytes)) {
            $tag = $reader->varint();
            $fields[] = [
                $tag >> 3,
                match ($tag & 7) {
                    0 => $reader->varint(),
                    1 => self::number('e', $reader->take(8)),
                    2 => $reader->take($reader->varint()),
                    5 => self::number('g', $reader->take(4)),
                    default => throw new UnexpectedValueException('Wire type not used by our tiles.'),
                },
            ];
        }

        return $fields;
    }

    /**
     * @return list<int>
     */
    public static function varints(string $bytes): array
    {
        $reader = new self($bytes);
        $values = [];
        while ($reader->offset < strlen($bytes)) {
            $values[] = $reader->varint();
        }

        return $values;
    }

    private static function number(string $format, string $bytes): float
    {
        /** @var array{1: float} $unpacked */
        $unpacked = unpack($format, $bytes);

        return $unpacked[1];
    }

    private function varint(): int
    {
        $value = 0;
        $shift = 0;
        do {
            $byte = ord($this->take(1)[0]);
            $value |= ($byte & 0x7f) << $shift;
            $shift += 7;
        } while ($byte >= 0x80);

        return $value;
    }

    private function take(int $length): string
    {
        $bytes = substr($this->bytes, $this->offset, $length);
        if (strlen($bytes) !== $length) {
            throw new UnexpectedValueException('The tile ends too early.');
        }
        $this->offset += $length;

        return $bytes;
    }
}
