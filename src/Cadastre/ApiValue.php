<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

/**
 * Reads a value of a JSON answer of the API. A missing value or one of another type is unknown.
 */
final class ApiValue
{
    public static function integer(mixed $value): ?int
    {
        return is_int($value) || is_float($value) ? (int) $value : null;
    }

    public static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * @return array<mixed>
     */
    public static function list(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
