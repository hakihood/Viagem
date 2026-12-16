<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use Closure;
use PDO;

/**
 * Where the extracts of the map are cut: the imported obce and some land around them.
 */
final readonly class ExtractBounds
{
    /**
     * About 10 to 17 km around the imported obce. The map lets the view go 0.1° past them
     * (frontend/src/map/okresView.ts), so an extract never ends inside the view.
     */
    private const float MARGIN_DEGREES = 0.15;

    /**
     * An extract whose edges are this close to where they should be still fits the territory.
     */
    private const float TOLERANCE_DEGREES = 0.01;

    /**
     * @param Closure(): PDO $pdo
     */
    public function __construct(
        private Closure $pdo,
    ) {}

    /**
     * @return array{float, float, float, float}|null west, south, east and north of the imported
     *     obce with the margin, in degrees, null when nothing is imported
     */
    public function wanted(): ?array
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

    /**
     * @param array{float, float, float, float} $wanted
     * @return bool whether the extract in the file, if there is one, was cut for these bounds
     */
    public static function fit(string $path, array $wanted): bool
    {
        if (!is_file($path)) {
            return false;
        }
        $actual = new PmtilesArchive($path)->bounds();

        return array_all(
            $wanted,
            static fn(float $value, int $index): bool => abs($actual[$index] - $value) <= self::TOLERANCE_DEGREES,
        );
    }
}
