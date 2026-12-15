<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Who is asking, which decides how much of a parcel they see (ADR 0004).
 */
enum Audience
{
    /** Anyone: open data and a link to the cadastre. */
    case Public;

    /**
     * The admin login comes with its own ticket, until then every request is public.
     */
    public static function of(ServerRequestInterface $request): self
    {
        return self::Public;
    }
}
