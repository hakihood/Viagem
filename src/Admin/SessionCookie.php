<?php

declare(strict_types=1);

namespace Viagem\Admin;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SensitiveParameter;

/**
 * The admin session cookie, the only cookie the app sets. It is strictly necessary
 * for the login, readable by no script and sent only to our API.
 */
final class SessionCookie
{
    public const string NAME = 'viagem_admin';

    public static function read(ServerRequestInterface $request): ?string
    {
        $token = $request->getCookieParams()[self::NAME] ?? null;

        return is_string($token) && preg_match('~^[0-9a-f]{64}$~', $token) === 1 ? $token : null;
    }

    public static function set(
        ResponseInterface $response,
        ServerRequestInterface $request,
        #[SensitiveParameter]
        string $token,
        int $maxAge,
    ): ResponseInterface {
        $cookie = sprintf('%s=%s; Path=/api; Max-Age=%d; HttpOnly; SameSite=Strict', self::NAME, $token, $maxAge);
        if ($request->getUri()->getScheme() === 'https') {
            $cookie .= '; Secure';
        }

        return $response->withAddedHeader('Set-Cookie', $cookie);
    }

    public static function clear(ResponseInterface $response, ServerRequestInterface $request): ResponseInterface
    {
        return self::set($response, $request, token: '', maxAge: 0);
    }
}
