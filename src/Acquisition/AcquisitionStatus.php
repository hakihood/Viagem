<?php

declare(strict_types=1);

namespace Viagem\Acquisition;

/**
 * Stav výkupu: where the talks about a parcel stand.
 */
enum AcquisitionStatus: string
{
    case Interest = 'interest';
    case Contacted = 'contacted';
    case Negotiating = 'negotiating';
    case Acquired = 'acquired';
    case Rejected = 'rejected';

    /**
     * @return string the name in the glossary
     */
    public function label(): string
    {
        return match ($this) {
            self::Interest => 'zájem',
            self::Contacted => 'osloveno',
            self::Negotiating => 'jedná se',
            self::Acquired => 'vykoupeno',
            self::Rejected => 'zamítnuto',
        };
    }
}
