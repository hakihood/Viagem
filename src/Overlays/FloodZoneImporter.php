<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use DateTimeImmutable;
use DOMDocument;
use DOMXPath;
use PDO;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Loads the záplavová území Q100 from the national file of HEIS VÚV, cut to the imported obce.
 */
final readonly class FloodZoneImporter
{
    public const string FILE = 'E_ISVS$ZAPL_UZ100.zip';

    /** The attribute table names its encoding in the .cpg file: UTF-8. */
    private const string ENCODING = 'UTF-8';

    private const string METADATA = 'MD_ISVS$ZaplavUzemi.xml';

    public function __construct(
        private PDO $pdo,
        private SourceFile $source,
        private ImportedArea $area,
    ) {}

    /**
     * Replaces all flood zones.
     *
     * @return DateTimeImmutable the date of the data, the last revision in the metadata
     */
    public function import(): DateTimeImmutable
    {
        $box = $this->area->box();

        return $this->source->open(self::FILE, function (string $path) use ($box): DateTimeImmutable {
            $date = self::revision($path);
            $this->pdo->beginTransaction();
            try {
                $this->pdo->exec('DELETE FROM flood_zone');
                $this->pdo->exec('CREATE TEMPORARY TABLE overlay_area ON COMMIT DROP AS
                    SELECT ST_Union(geom) AS geom FROM municipality');
                // The zones are long strips along the streams. Cut into pieces they are
                // quick to test against one parcel.
                $insert = $this->pdo->prepare("
                    INSERT INTO flood_zone (stream, geom)
                    SELECT :stream, (ST_Dump(piece)).geom
                    FROM overlay_area,
                        ST_MakeValid(ST_BuildArea(ST_GeomFromWKB(decode(:wkb, 'hex'), 5514))) AS zone,
                        ST_Subdivide(ST_CollectionExtract(ST_Intersection(zone, overlay_area.geom), 3), 256) AS piece
                ");
                foreach (ZippedShapefile::polygons($path, self::ENCODING, $box) as ['wkb' => $wkb, 'row' => $row]) {
                    $insert->execute(['stream' => $row['NAZ_TOK'], 'wkb' => bin2hex($wkb)]);
                }
                $this->pdo->commit();
            } catch (Throwable $exception) {
                $this->pdo->rollBack();
                throw $exception;
            }

            return $date;
        });
    }

    private static function revision(string $path): DateTimeImmutable
    {
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::RDONLY);
        $xml = $zip->getFromName(self::METADATA);
        $zip->close();
        $document = new DOMDocument();
        if (!is_string($xml) || !$document->loadXML($xml)) {
            throw new RuntimeException(sprintf('%s has no metadata file %s.', self::FILE, self::METADATA));
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('gmd', 'http://www.isotc211.org/2005/gmd');
        $xpath->registerNamespace('gco', 'http://www.isotc211.org/2005/gco');
        $date = $xpath->evaluate(
            'string(/gmd:MD_Metadata/gmd:identificationInfo/gmd:MD_DataIdentification'
            . '/gmd:citation/gmd:CI_Citation/gmd:date/gmd:CI_Date'
            . "[gmd:dateType/gmd:CI_DateTypeCode/@codeListValue = 'revision']/gmd:date/gco:Date)",
        );
        if (!is_string($date) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            throw new RuntimeException(sprintf('The metadata of %s state no revision date.', self::FILE));
        }

        return new DateTimeImmutable($date);
    }
}
