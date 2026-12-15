<?php

declare(strict_types=1);

namespace Viagem\Landing;

/**
 * A grid of one byte pixels that polygons are painted into, written as a greyscale PNG.
 *
 * A pixel belongs to the polygon its centre lies in. Neighbouring parcels therefore never
 * overlap, and a kind of land covers as many pixels as its share of the land, even where most
 * of its parcels are smaller than a pixel.
 */
final class PixelGrid
{
    /** @var array<int, string> rows from the top, one byte per pixel */
    private array $rows;

    /**
     * @param positive-int $width
     * @param positive-int $height
     */
    public function __construct(
        private readonly int $width,
        private readonly int $height,
    ) {
        $this->rows = array_fill(0, $height, str_repeat("\0", $width));
    }

    /**
     * Paints a polygon. Its holes are the parts inside an even number of its rings.
     *
     * @param list<list<array{float, float}>> $rings closed, in pixels from the top left corner
     * @param int<0, 255> $value
     */
    public function paint(array $rings, int $value): void
    {
        foreach ($this->crossings($rings) as $y => $crossings) {
            sort($crossings);
            foreach (array_chunk($crossings, 2) as $span) {
                $from = max(0, (int) ceil($span[0] - 0.5));
                $until = min($this->width, (int) ceil(($span[1] ?? $span[0]) - 0.5));
                for ($x = $from; $x < $until; $x++) {
                    $this->rows[$y][$x] = chr($value);
                }
            }
        }
    }

    /**
     * @param list<list<array{float, float}>> $rings
     * @return array<int, non-empty-list<float>> where the rings cross the middle of each row
     */
    private function crossings(array $rings): array
    {
        $crossings = [];
        foreach ($rings as $ring) {
            $last = count($ring) - 1;
            for ($i = 0; $i < $last; $i++) {
                [$x1, $y1] = $ring[$i];
                [$x2, $y2] = $ring[$i + 1];
                $from = max(0, (int) ceil(min($y1, $y2) - 0.5));
                $until = min($this->height, (int) ceil(max($y1, $y2) - 0.5));
                for ($y = $from; $y < $until; $y++) {
                    $crossings[$y][] = $x1 + ((($y + 0.5 - $y1) / ($y2 - $y1)) * ($x2 - $x1));
                }
            }
        }

        return $crossings;
    }

    /**
     * The grid as an 8 bit greyscale PNG, see https://www.w3.org/TR/png-3/
     */
    public function png(): string
    {
        // Rows without a filter: the values are codes, so differences between them mean nothing.
        $data = "\0" . implode("\0", $this->rows);

        return (
            "\x89PNG\r\n\x1a\n"
            . self::chunk('IHDR', pack('NNCCCCC', $this->width, $this->height, 8, 0, 0, 0, 0))
            . self::chunk('IDAT', (string) gzcompress($data, level: 9))
            . self::chunk('IEND', '')
        );
    }

    private static function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }
}
