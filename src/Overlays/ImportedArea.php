<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use PDO;
use RuntimeException;

/**
 * The obce imported from RÚIAN. Overlays are imported for them only.
 */
final readonly class ImportedArea
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @return list<int> RÚIAN codes of the okresy the imported obce lie in
     */
    public function districts(): array
    {
        $statement = $this->pdo->prepare('SELECT DISTINCT district_code FROM municipality ORDER BY district_code');
        $statement->execute();

        /** @var list<int> */
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @return array{float, float, float, float} the bounding box of the imported obce in S-JTSK
     */
    public function box(): array
    {
        $statement = $this->pdo->prepare('
            SELECT ST_XMin(e), ST_YMin(e), ST_XMax(e), ST_YMax(e)
            FROM (SELECT ST_Extent(geom) AS e FROM municipality) AS extent
            WHERE e IS NOT NULL
        ');
        $statement->execute();
        /** @var array{float, float, float, float}|false $box */
        $box = $statement->fetch(PDO::FETCH_NUM);
        if ($box === false) {
            throw new RuntimeException('Import the obce from RÚIAN first, overlays are imported for them.');
        }

        return $box;
    }
}
