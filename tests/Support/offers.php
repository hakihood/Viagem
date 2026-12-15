<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Viagem\Kernel\Application;

/*
 * Contact details in these tests use reserved values that belong to no one: the
 * example.com domain (RFC 2606) and IP addresses from TEST-NET-3 (RFC 5737).
 * The parcels are real, from the RÚIAN excerpt of Jičín.
 */

/** st. 11/4 in KÚ Jičín, 1 m² in the fixture. */
const BUILDING_PARCEL = 1_753_233_604;

/** 1726/1 in KÚ Jičín, orná půda of 36 467 m² in the fixture. */
const FIELD_PARCEL = 1_762_045_604;

/**
 * @param array<mixed> $body
 */
function submit_offer(Application $app, array $body, string $ip = '203.0.113.10'): ResponseInterface
{
    return $app->handle(new ServerRequest(
        'POST',
        '/api/offers',
        ['Content-Type' => 'application/json'],
        json_encode($body, JSON_THROW_ON_ERROR),
        '1.1',
        ['REMOTE_ADDR' => $ip],
    ));
}

/**
 * @param array<mixed> $changes
 * @return array<mixed> a valid offer, changed by $changes
 */
function offer(array $changes = []): array
{
    return [
        'parcels' => [['id' => FIELD_PARCEL, 'share' => '1/4'], ['id' => BUILDING_PARCEL, 'share' => null]],
        'name' => 'Majitel z testu',
        'email' => 'majitel@example.com',
        'phone' => '',
        'consent' => true,
        'consentVersion' => '2026-12-15',
        'website' => '',
        ...$changes,
    ];
}

function delete_offer(Application $app, #[SensitiveParameter] string $token): ResponseInterface
{
    return $app->handle(
        new ServerRequest('POST', '/api/offers/deletion', ['Content-Type' => 'application/json'], json_encode([
            'token' => $token,
        ], JSON_THROW_ON_ERROR)),
    );
}

function deletion_token(ResponseInterface $response): string
{
    expect($response->getStatusCode())->toBe(201);
    /** @var array{deletionToken: string} $body */
    $body = json_body($response);

    return $body['deletionToken'];
}
