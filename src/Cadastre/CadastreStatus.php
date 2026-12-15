<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

/**
 * How a lookup in the cadastre REST API ended.
 */
enum CadastreStatus: string
{
    /** No API key is configured, only links. */
    case NotConfigured = 'notConfigured';

    /** The cadastre knows the parcel. */
    case Found = 'found';

    /** The cadastre does not know the parcel by its id nor by its parcelní číslo. */
    case NotFound = 'notFound';

    /** The daily limit of calls is used up (HTTP 429). */
    case LimitReached = 'limitReached';

    /** The API refused the key (HTTP 401 or 403). */
    case KeyRejected = 'keyRejected';

    /** The API did not answer in time, or answered with an error. */
    case Unavailable = 'unavailable';

    /**
     * @param int $httpStatus 0 when no answer came in time
     * @param array<mixed>|null $parcel the Parcela of the answer, an empty array when none was found
     */
    public static function of(int $httpStatus, ?array $parcel): self
    {
        return match (true) {
            $httpStatus === 429 => self::LimitReached,
            $httpStatus === 401, $httpStatus === 403 => self::KeyRejected,
            $httpStatus !== 200, $parcel === null => self::Unavailable,
            $parcel === [] => self::NotFound,
            default => self::Found,
        };
    }

    /**
     * @return bool whether the answer is worth keeping: the parcel was found, or surely is not there
     */
    public function isDefinite(): bool
    {
        return $this === self::Found || $this === self::NotFound;
    }
}
