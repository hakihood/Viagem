<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

use PDO;

/**
 * The identity of imported parcels, as the cadastre needs it for a lookup.
 */
final readonly class CadastreParcels
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @param int $id the RÚIAN id of the parcel
     */
    public function find(int $id): ?ParcelIdentity
    {
        $statement = $this->pdo->prepare('
            SELECT id, cadastral_area_code, numbering_type, number, subdivision FROM parcel WHERE id = :id
        ');
        $statement->execute(['id' => $id]);
        /** @var array{id: int, cadastral_area_code: int, numbering_type: int, number: int, subdivision: int|null}|false $row */
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : new ParcelIdentity(
                $row['id'],
                $row['cadastral_area_code'],
                $row['numbering_type'],
                $row['number'],
                $row['subdivision'],
            );
    }
}
