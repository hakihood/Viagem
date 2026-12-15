<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface;
use Viagem\Kernel\Application;

/** 1042/16 in KÚ Jičín, ovocný sad of 11 417 m² with a základní cena of 118 896,59 Kč. */
const ORCHARD_PARCEL = 1_761_072_604;

/** 514 in KÚ Veliš u Jičína, zahrada of 625 m², in the second excerpt. */
const GARDEN_PARCEL = 30_135_512_010;

/**
 * @param array<mixed> $body
 * @param array{cookie: string, csrf: string} $admin
 */
function admin_post(Application $app, string $path, array $body, #[SensitiveParameter] array $admin): ResponseInterface
{
    return admin_request($app, 'POST', $path, $body, $admin);
}

/**
 * @param list<int> $parcels
 * @param array{cookie: string, csrf: string} $admin
 */
function create_campaign(Application $app, array $parcels, #[SensitiveParameter] array $admin): int
{
    $response = admin_post($app, '/api/admin/campaigns', ['parcels' => $parcels], $admin);
    expect($response->getStatusCode())->toBe(201);
    /** @var array{id: int} $body */
    $body = json_body($response);

    return $body['id'];
}

/**
 * @param array{cookie: string, csrf: string} $admin
 * @return array{status: string|null, history: list<array{status: string|null, changedAt: string, username: string}>}
 */
function acquisition_of(Application $app, int $parcel, #[SensitiveParameter] array $admin): array
{
    /** @var array{status: string|null, history: list<array{status: string|null, changedAt: string, username: string}>} */
    return json_body(admin_request(
        $app,
        'GET',
        sprintf('/api/admin/parcels/%d/acquisition', $parcel),
        session: $admin,
    ));
}
