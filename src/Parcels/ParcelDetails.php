<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use PDO;

/**
 * The open data facts of one parcel, read from the imported RÚIAN data.
 *
 * @phpstan-type Code array{code: int, name: string}
 * @phpstan-type Facts array{
 *     id: int,
 *     number: string,
 *     cadastralArea: Code,
 *     municipality: Code,
 *     area: int,
 *     landType: Code,
 *     landUse: Code|null,
 *     protections: list<Code>,
 *     bpej: list<array{code: string, area: int}>,
 *     bounds: list<float>,
 * }
 */
final readonly class ParcelDetails
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @param int $id the RÚIAN id of the parcel
     * @return Facts|null
     */
    public function find(int $id): ?array
    {
        // Bonitované díly as RÚIAN publishes them, without our rounding correction.
        $statement = $this->pdo->prepare("
            SELECT json_build_object(
                'id', p.id,
                'number', p.label,
                'cadastralArea', json_build_object('code', ca.code, 'name', ca.name),
                'municipality', json_build_object('code', m.code, 'name', m.name),
                'area', p.area,
                'landType', json_build_object('code', p.land_type, 'name', lt.name),
                'landUse', CASE WHEN p.land_use IS NOT NULL
                    THEN json_build_object('code', p.land_use, 'name', lu.name) END,
                'protections', coalesce((
                    SELECT json_agg(json_build_object('code', pr.code, 'name', pr.name) ORDER BY o.position)
                    FROM unnest(p.protections) WITH ORDINALITY AS o (code, position)
                    JOIN protection pr ON pr.code = o.code
                ), '[]'),
                'bpej', coalesce((
                    SELECT json_agg(json_build_object('code', b.bpej, 'area', b.area - b.rounding_correction)
                        ORDER BY b.position)
                    FROM bpej_part b WHERE b.parcel_id = p.id
                ), '[]'),
                'bounds', (
                    SELECT json_build_array(ST_XMin(e), ST_YMin(e), ST_XMax(e), ST_YMax(e))
                    FROM ST_Transform(p.geom, 4326) AS g, box2d(g) AS e
                )
            )
            FROM parcel p
            JOIN cadastral_area ca ON ca.code = p.cadastral_area_code
            JOIN municipality m ON m.code = ca.municipality_code
            JOIN land_type lt ON lt.code = p.land_type
            LEFT JOIN land_use lu ON lu.code = p.land_use
            WHERE p.id = :id
        ");
        $statement->execute(['id' => $id]);
        $json = $statement->fetchColumn();

        if (!is_string($json)) {
            return null;
        }

        /** @var Facts $facts */
        $facts = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);

        return $facts;
    }
}
