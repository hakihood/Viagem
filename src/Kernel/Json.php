<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use JsonException;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * JSON responses for the API.
 */
final class Json
{
    public static function response(mixed $data, int $status = 200): ResponseInterface
    {
        return new Response(
            $status,
            ['Content-Type' => 'application/json'],
            json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
    }

    /**
     * @return array<array-key, mixed>|null the JSON object or array in the request body, or null when there is none
     */
    public static function body(ServerRequestInterface $request): ?array
    {
        try {
            $body = json_decode((string) $request->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($body) ? $body : null;
    }
}
