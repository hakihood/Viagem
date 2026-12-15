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

    /**
     * The list vlastnictví number and the plomby of a parcel, for the admin only. Never
     * throws: an outage or a used up limit comes back as the status of the lookup.
     */
    public function lookup(ParcelIdentity $parcel): CadastreLookup;
}
