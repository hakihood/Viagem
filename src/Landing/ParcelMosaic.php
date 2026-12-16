<?php

declare(strict_types=1);

namespace Viagem\Landing;

use PDO;

/**
 * The mosaic of parcels for the landing page: one image with the druh pozemku of every place in
 * the imported territory, and a few counts to show beside it. The landing page cannot use the
 * vector tiles, as the whole okres in them is too heavy for a first visit.
 */
final readonly class ParcelMosaic
{
    /** In the okres Jičín a pixel of this many is about 22 m wide. */
    private const int WIDTH = 2048;

    private const int BATCH = 10_000;

    /**
     * @param string $directory where the web server finds mosaic.png and mosaic.json
     */
    public function __construct(
        private PDO $pdo,
        private string $directory,
    ) {}

    /**
     * Draws the mosaic of everything imported.
     *
     * @return string|null what was done, null when nothing is imported
     */
    public function draw(): ?string
    {
        $extent = $this->extent();
        if ($extent === null) {
            return null;
        }
        $png = $this->grid($extent['box'])->png();
        $facts = json_encode(['bounds' => $extent['degrees'], ...$this->counts()], JSON_THROW_ON_ERROR);

        if (!is_dir($this->directory)) {
            mkdir($this->directory, recursive: true);
        }
        foreach (['mosaic.png' => $png, 'mosaic.json' => $facts] as $name => $content) {
            $target = $this->directory . '/' . $name;
            file_put_contents($target . '.partial', $content);
            rename($target . '.partial', $target);
        }

        return sprintf('The mosaic of the landing page has %d kB.', (int) round(strlen($png) / 1000));
    }

    /**
     * @return array{
     *     box: array{float, float, float, float},
     *     degrees: array{float, float, float, float},
     * }|null west, south, east and north of the imported obce in EPSG:3857 and in degrees
     */
    private function extent(): ?array
    {
        $statement = $this->pdo->prepare('
            SELECT json_build_object(
                \'box\', json_build_array(ST_XMin(box), ST_YMin(box), ST_XMax(box), ST_YMax(box)),
                \'degrees\', json_build_array(ST_XMin(deg), ST_YMin(deg), ST_XMax(deg), ST_YMax(deg))
            )
            FROM (SELECT ST_SetSRID(ST_Extent(geom_3857)::geometry, 3857) AS box FROM municipality) AS extent,
                ST_Transform(box, 4326) AS deg
            WHERE box IS NOT NULL
        ');
        $statement->execute();
        $json = $statement->fetchColumn();

        if (!is_string($json)) {
            return null;
        }

        /** @var array{box: array{float, float, float, float}, degrees: array{float, float, float, float}} */
        return json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param array{float, float, float, float} $box
     */
    private function grid(array $box): PixelGrid
    {
        [$west, $south, $east, $north] = $box;
        $scale = self::WIDTH / ($east - $west);
        $grid = new PixelGrid(self::WIDTH, max(1, (int) round(($north - $south) * $scale)));

        $statement = $this->pdo->prepare('
            SELECT id, land_type,
                ST_AsGeoJSON(ST_TransScale(geom_3857, -:west::float8, -:north::float8, :scale::float8, -:scale::float8), 2)
                    AS shape
            FROM parcel WHERE id > :after ORDER BY id LIMIT :batch
        ');
        $after = 0;
        do {
            $statement->execute([
                'west' => $west,
                'north' => $north,
                'scale' => $scale,
                'after' => $after,
                'batch' => self::BATCH,
            ]);
            /** @var list<array{id: int, land_type: int<0, 255>, shape: string}> $parcels */
            $parcels = $statement->fetchAll(PDO::FETCH_ASSOC);
            foreach ($parcels as $parcel) {
                /** @var array{coordinates: list<list<array{float, float}>>} $shape */
                $shape = json_decode($parcel['shape'], associative: true, flags: JSON_THROW_ON_ERROR);
                $grid->paint($shape['coordinates'], $parcel['land_type']);
                $after = $parcel['id'];
            }
        } while ($parcels !== []);

        return $grid;
    }

    /**
     * @return array{parcels: int, municipalities: int, cadastralAreas: int, area: int, farmlandArea: int}
     *     areas are sums of výměra in m², farmland are the druhy pozemku 2 to 7
     */
    private function counts(): array
    {
        $statement = $this->pdo->prepare('
            SELECT json_build_object(
                \'parcels\', count(*),
                \'municipalities\', (SELECT count(*) FROM municipality),
                \'cadastralAreas\', (SELECT count(*) FROM cadastral_area),
                \'area\', coalesce(sum(area), 0),
                \'farmlandArea\', coalesce(sum(area) FILTER (WHERE land_type BETWEEN 2 AND 7), 0)
            )
            FROM parcel
        ');
        $statement->execute();

        /** @var array{parcels: int, municipalities: int, cadastralAreas: int, area: int, farmlandArea: int} */
        return json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);
    }
}
