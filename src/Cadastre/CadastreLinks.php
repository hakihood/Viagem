<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

/**
 * Pages of ČÚZK that show a parcel.
 */
final readonly class CadastreLinks
{
    /**
     * @param string $url the parcel in Nahlížení do katastru nemovitostí
     * @param string $fallbackUrl the parcel in Veřejný dálkový přístup to RÚIAN, for when Nahlížení is down
     */
    public function __construct(
        public string $url,
        public string $fallbackUrl,
    ) {}
}
