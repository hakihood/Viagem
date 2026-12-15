<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

/**
 * The way to the official record of a parcel in the cadastre (ADR 0002). Which
 * implementation runs is chosen by configuration: without an API key only links.
 */
interface CadastreGateway
{
    /**
     * Where anyone can look the parcel up at ČÚZK. Never calls ČÚZK.
     *
     * @param int $parcelId the RÚIAN id of the parcel
     */
    public function links(int $parcelId): CadastreLinks;
}
