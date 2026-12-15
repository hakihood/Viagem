<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

use Override;

/**
 * The gateway without an API key: it only builds links. Nahlížení do KN has no
 * documented URL format, this one was checked by hand (docs/research/overene-zdroje.md).
 */
final readonly class LinkOnlyCadastre implements CadastreGateway
{
    #[Override]
    public function links(int $parcelId): CadastreLinks
    {
        return new CadastreLinks(
            url: sprintf('https://nahlizenidokn.cuzk.gov.cz/ZobrazObjekt.aspx?typ=parcela&id=%d', $parcelId),
            fallbackUrl: sprintf('https://vdp.cuzk.gov.cz/vdp/ruian/parcely/%d', $parcelId),
        );
    }

    #[Override]
    public function lookup(ParcelIdentity $parcel): CadastreLookup
    {
        return new CadastreLookup(CadastreStatus::NotConfigured);
    }
}
