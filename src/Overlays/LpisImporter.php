<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use DateTimeImmutable;
use Generator;
use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Loads the díly půdních bloků from the LPIS export of each okres, a zip with one zipped
 * shapefile per katastrální území, and links them to the parcels they lie on.
 *
 * Only the shapefiles are read. The XML export of LPIS holds personal data of the farmers.
 */
final readonly class LpisImporter
{
    /** The attribute tables have no .cpg file. Č in "Jičín" is byte E8, as in Windows-1250. */
    private const string ENCODING = 'CP1250';

    public function __construct(
        private PDO $pdo,
        private SourceFile $source,
        private ImportedArea $area,
    ) {}

    /**
     * Replaces all díly with those of the export of the given day.
     *
     * @return int the number of díly
     */
    public function import(DateTimeImmutable $date): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec('DELETE FROM lpis_block');
            $insert = $this->pdo->prepare("
                INSERT INTO lpis_block (id, square, code, culture, culture_name, area_ha, cadastral_area_code, user_id, geom)
                SELECT :id, :square, :code, :culture, :culture_name, :area_ha, :cadastral_area_code, :user_id, geom
                FROM ST_Multi(ST_CollectionExtract(ST_MakeValid(
                    ST_BuildArea(ST_GeomFromWKB(decode(:wkb, 'hex'), 5514))
                ), 3)) AS geom
                WHERE NOT ST_IsEmpty(geom)
            ");
            $count = 0;
            foreach ($this->area->districts() as $district) {
                $name = sprintf('%s-%d-DPB-SHP.zip', $date->format('Ymd'), $district);
                $count += $this->source->open($name, static function (string $path) use ($insert): int {
                    $count = 0;
                    foreach (self::cadastralAreaFiles($path) as $file) {
                        $count += self::load($file, $insert);
                    }

                    return $count;
                });
            }
            $this->link();
            $this->pdo->commit();

            return $count;
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * @return Generator<int, string> the paths of the zips of the katastrální území, deleted after use
     */
    private static function cadastralAreaFiles(string $path): Generator
    {
        $export = new ZipArchive();
        if ($export->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException(sprintf('%s is not a zip.', $path));
        }
        try {
            for ($index = 0; $index < $export->numFiles; $index++) {
                $name = (string) $export->getNameIndex($index);
                if (!str_ends_with($name, '-DPB-SHP-A.zip')) {
                    continue;
                }
                $file = SourceFile::temporaryPath();
                file_put_contents($file, (string) $export->getFromIndex($index));
                try {
                    yield $file;
                } finally {
                    unlink($file);
                }
            }
        } finally {
            $export->close();
        }
    }

    private static function load(string $path, PDOStatement $insert): int
    {
        $count = 0;
        foreach (ZippedShapefile::polygons($path, self::ENCODING) as ['wkb' => $wkb, 'row' => $row]) {
            $insert->execute([
                'id' => (int) $row['ID_DPB'],
                'square' => $row['CTVEREC'],
                'code' => $row['ZKOD_DPB'],
                'culture' => (int) $row['KULTURA'],
                'culture_name' => $row['KULTURANAZ'],
                'area_ha' => $row['VYMERA'],
                'cadastral_area_code' => (int) $row['KU_KOD'],
                'user_id' => $row['ID_UZ'] === '' ? null : (int) $row['ID_UZ'],
                'wkb' => bin2hex($wkb),
            ]);
            $count += $insert->rowCount();
        }

        return $count;
    }

    /**
     * Links every parcel to the díly on it. An overlap counts from 10 m² and from 1 % of the
     * registered area of the parcel, smaller ones come from boundaries drawn differently.
     */
    private function link(): void
    {
        $this->pdo->exec('DELETE FROM parcel_lpis_block');
        $this->pdo->exec('
            INSERT INTO parcel_lpis_block (parcel_id, block_id, area)
            SELECT parcel_id, block_id, area
            FROM (
                SELECT p.id AS parcel_id, b.id AS block_id, p.area AS parcel_area,
                    round(ST_Area(ST_Intersection(p.geom, b.geom)))::integer AS area
                FROM parcel p
                JOIN lpis_block b ON b.geom && p.geom AND ST_Intersects(b.geom, p.geom)
            ) AS overlap
            WHERE area >= 10 AND area >= 0.01 * parcel_area
        ');
    }
}
