<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use Generator;
use RuntimeException;
use ZipArchive;

/**
 * A shapefile packed in a zip, the way LPIS and HEIS VÚV publish their data.
 */
final class ZippedShapefile
{
    /**
     * @param string $path the zip
     * @param string $encoding of the attribute table, for iconv
     * @param array{float, float, float, float}|null $box see Shapefile::rings()
     * @return Generator<int, array{wkb: string, row: array<string, string>}> each polygon with its
     *     attributes, polygons without rings (in the box) left out
     */
    public static function polygons(string $path, string $encoding, ?array $box = null): Generator
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException(sprintf('%s is not a zip.', $path));
        }
        try {
            $base = self::base($zip);
            $shp = $zip->getStream($base . '.shp');
            $dbf = $zip->getStream($base . '.dbf');
            if ($shp === false || $dbf === false) {
                throw new RuntimeException(sprintf('The shapefile %s in %s is incomplete.', $base, $path));
            }

            $rows = Dbf::rows($dbf, $encoding);
            foreach (Shapefile::rings($shp, $box) as $wkb) {
                if (!$rows->valid()) {
                    throw new RuntimeException(sprintf('The shapefile %s has more shapes than attribute rows.', $base));
                }
                $row = $rows->current();
                $rows->next();
                if ($wkb !== null) {
                    yield ['wkb' => $wkb, 'row' => $row];
                }
            }
        } finally {
            $zip->close();
        }
    }

    private static function base(ZipArchive $zip): string
    {
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = (string) $zip->getNameIndex($index);
            if (str_ends_with($name, '.shp')) {
                return substr($name, offset: 0, length: -4);
            }
        }

        throw new RuntimeException('The zip holds no shapefile.');
    }
}
