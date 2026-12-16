<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use Psr\Http\Message\ResponseInterface;

/**
 * Lets a CDN in front of the app keep a public answer that changes only with an import. After
 * an hour it still answers at once and asks the app for a fresh one behind the visitor's back.
 * Browsers do not read this header. Never use it for anything that depends on who is asking.
 */
final class SharedCache
{
    public static function allow(ResponseInterface $response): ResponseInterface
    {
        return $response->withHeader('CDN-Cache-Control', 'public, max-age=3600, stale-while-revalidate=604800');
    }
}
