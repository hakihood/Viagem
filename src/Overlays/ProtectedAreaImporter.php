<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use PDO;
use Throwable;

/**
 * Loads the zvláště chráněná území and the Natura 2000 sites from the WFS of AOPK ČR, cut
 * to the imported obce.
 */
final readonly class ProtectedAreaImporter
{
    /** Our kind of area by the feature type of the WFS. */
    public const array TYPES = [
        'vzchu' => 'Velkoplosna_zvlaste_chranena_uzemi__VZCHU_',
        'mzchu' => 'Maloplosna_zvlaste_chranena_uzemi__MZCHU_',
        'evl' => 'Evropsky_vyznamne_lokality',
        'po' => 'Ptaci_oblasti',
    ];

    public function __construct(
        private PDO $pdo,
        private ProtectedAreaSource $source,
        private ImportedArea $area,
    ) {}

    /**
     * Replaces all protected areas.
     *
     * @return int the number of areas that reach into the imported obce
     */
    public function import(): int
    {
        $box = $this->area->box();
        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec('DELETE FROM protected_area');
            $this->pdo->exec('CREATE TEMPORARY TABLE overlay_area ON COMMIT DROP AS
                SELECT ST_Union(geom) AS geom FROM municipality');
            $insert = $this->pdo->prepare('
                INSERT INTO protected_area (kind, code, category, name, geom)
                SELECT :kind, :code, :category, :name, clipped
                FROM overlay_area AS area,
                    ST_Multi(ST_CollectionExtract(ST_Intersection(
                        ST_MakeValid(ST_SetSRID(ST_GeomFromGeoJSON(:geometry), 5514)),
                        area.geom
                    ), 3)) AS clipped
                WHERE NOT ST_IsEmpty(clipped)
            ');
            $count = 0;
            foreach (self::TYPES as $kind => $type) {
                foreach ($this->source->features($type, $box) as $feature) {
                    $properties = $feature['properties'];
                    $insert->execute([
                        'kind' => $kind,
                        'code' => self::text($properties, 'KOD'),
                        'category' => self::text($properties, 'KAT'),
                        'name' => self::text($properties, 'NAZEV'),
                        'geometry' => json_encode($feature['geometry'], flags: JSON_THROW_ON_ERROR),
                    ]);
                    $count += $insert->rowCount();
                }
            }
            $this->pdo->commit();

            return $count;
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $properties
     */
    private static function text(array $properties, string $name): string
    {
        $value = $properties[$name] ?? null;

        return is_scalar($value) ? (string) $value : '';
    }
}
