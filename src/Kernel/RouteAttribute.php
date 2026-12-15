<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use LogicException;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Typed access to the variables of a route, for example {layer}.
 */
final class RouteAttribute
{
    public static function text(ServerRequestInterface $request, string $name): string
    {
        $value = $request->getAttribute($name);

        return is_string($value) ? $value : throw new LogicException(sprintf('The route has no {%s}.', $name));
    }

    /**
     * For a {name:number} variable. A number too large for PHP becomes the largest integer.
     */
    public static function integer(ServerRequestInterface $request, string $name): int
    {
        return (int) self::text($request, $name);
    }
}
