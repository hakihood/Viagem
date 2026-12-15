<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

/**
 * How the cadastre knows a parcel: by its id, or by katastrální území and parcelní číslo.
 */
final readonly class ParcelIdentity
{
    /**
     * @param int $id the RÚIAN id of the parcel
     * @param int $numberingType 1 stavební parcela, 2 pozemková parcela
     */
    public function __construct(
        public int $id,
        public int $cadastralAreaCode,
        public int $numberingType,
        public int $number,
        public ?int $subdivision,
    ) {}
}
