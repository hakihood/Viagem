<?php

declare(strict_types=1);

namespace Viagem\Offers;

/**
 * A text field of a submitted form.
 */
final class FormField
{
    /**
     * @param array<array-key, mixed> $body
     * @return string|null the trimmed text, or null when it is missing, empty or too long
     */
    public static function text(array $body, string $name, int $maxLength): ?string
    {
        $value = $body[$name] ?? null;
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' || mb_strlen($value) > $maxLength ? null : $value;
    }
}
