<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use Closure;
use DateTimeImmutable;
use PDO;
use Viagem\Platform\Datasets;

/**
 * The basemap of the imported territory, cut out of a Protomaps build with `pmtiles extract`.
 * The web server hands the file out as it is, the browser reads it with range requests.
 */
final readonly class BasemapExtract
{
    /**
     * About 10 to 17 km around the imported obce. The map lets the view go 0.1° past them
     * (frontend/src/map/okresView.ts), so the basemap never ends inside the view.
     */
    private const float MARGIN_DEGREES = 0.15;

    /**
     * A basemap whose edges are this close to where they should be still fits the territory.
     */
    private const float TOLERANCE_DEGREES = 0.01;

    /**
     * @param Closure(): PDO $pdo
     * @param Closure(): Datasets $datasets
     * @param string $directory where the web server finds basemap.pmtiles
     * @param string|null $source URL or path of a Protomaps build, null for the newest daily build
     */
    public function __construct(
        private Closure $pdo,
        private Closure $datasets,
        private string $directory,
        private ?string $source,
    ) {}

    /**
     * Cuts the basemap again, unless the one there already fits the imported territory.
     *
     * @return string|null what was done, null when nothing is imported
     */
    public function refresh(): ?string
    {
        $bounds = $this->bounds();
        if ($bounds === null) {
            return null;
        }
        if (is_file($this->target()) && self::fits(new PmtilesArchive($this->target())->bounds(), $bounds)) {
            return 'The basemap still fits the imported territory.';
        }

        return $this->extract($this->source);
    }

    /**
     * Cuts the basemap of the imported territory.
     *
     * @param string|null $source URL or path of a Protomaps build, null for the configured one
     * @return string|null what was done, null when nothing is imported
     */
    public function extract(?string $source = null): ?string
    {
        $bounds = $this->bounds();
        if ($bounds === null) {
            return null;
        }
        $source ??= $this->source ?? ProtomapsBuild::newest();

        if (!is_dir($this->directory)) {
            mkdir($this->directory, recursive: true);
        }
        $target = $this->target();
        $partial = $target . '.partial';
        ProtomapsBuild::extract($source, $partial, $bounds);
        $metadata = new PmtilesArchive($partial)->metadata();
        rename($partial, $target);

        $osm = $metadata['planetiler:osm:osmosisreplicationtime'] ?? null;
        if (is_string($osm)) {
            ($this->datasets)()->record('basemap', new DateTimeImmutable($osm)->setTime(hour: 0, minute: 0));
        }

        return sprintf(
            'The basemap of %s with OpenStreetMap data of %s is in %s.',
            implode(', ', array_map(static fn(float $value): string => sprintf('%.4F', $value), $bounds)),
            is_string($osm) ? $osm : 'an unknown date',
            $target,
        );
    }

    private function target(): string
    {
        return $this->directory . '/basemap.pmtiles';
    }

    /**
     * @param array{float, float, float, float} $actual
     * @param array{float, float, float, float} $wanted
     */
    private static function fits(array $actual, array $wanted): bool
    {
        return array_all(
            $wanted,
            static fn(float $value, int $index): bool => abs($actual[$index] - $value) <= self::TOLERANCE_DEGREES,
        );
    }

    /**
     * @return array{float, float, float, float}|null west, south, east and north of the imported
     *     obce with the margin, in degrees
     */
    private function bounds(): ?array
    {
        $statement = ($this->pdo)()->prepare('
            SELECT
                ST_XMin(box) - :margin,
                ST_YMin(box) - :margin,
                ST_XMax(box) + :margin,
                ST_YMax(box) + :margin
            FROM (
                SELECT ST_Transform(ST_SetSRID(ST_Extent(geom_3857)::geometry, 3857), 4326) AS box
                FROM municipality
            ) AS extent
            WHERE box IS NOT NULL
        ');
        $statement->execute(['margin' => self::MARGIN_DEGREES]);
        /** @var array{float|string, float|string, float|string, float|string}|false $row */
        $row = $statement->fetch(PDO::FETCH_NUM);
        if ($row === false) {
            return null;
        }

        return [(float) $row[0], (float) $row[1], (float) $row[2], (float) $row[3]];
    }
}
