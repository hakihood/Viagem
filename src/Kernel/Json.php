<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;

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
}
