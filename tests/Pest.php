<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface;
use Viagem\Tests\Support\TestDatabase;

require_once __DIR__ . '/Support/admin.php';
require_once __DIR__ . '/Support/campaigns.php';
require_once __DIR__ . '/Support/offers.php';
require_once __DIR__ . '/Support/pmtiles.php';
require_once __DIR__ . '/Support/tiles.php';

/*
 * Feature tests drive the app through its outer interface (HTTP and console, in
 * process) against a real PostGIS database. Each test starts from an empty one.
 */
pest()->in('Feature')->beforeEach(function (): void {
    TestDatabase::reset();
});

function json_body(ResponseInterface $response): mixed
{
    return json_decode((string) $response->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
}
