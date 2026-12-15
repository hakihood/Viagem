<?php

declare(strict_types=1);

namespace Viagem\Offers;

/**
 * A spoluvlastnický podíl, a fraction of a parcel such as 1/4. The whole parcel is
 * no share at all, so 1/1 or an empty field mean null.
 */
final readonly class OwnershipShare
{
    private function __construct(
        public int $numerator,
        public int $denominator,
    ) {}

    /**
     * @return self|null|false the share, null for the whole parcel, false when the text is no valid share
     */
    public static function parse(mixed $text): self|false|null
    {
        if ($text === null || $text === '') {
            return null;
        }

        if (!is_string($text) || preg_match('~^\s*(\d{1,12})\s*/\s*(\d{1,12})\s*$~', $text, $match) !== 1) {
            return false;
        }

        $numerator = (int) $match[1];
        $denominator = (int) $match[2];
        if ($numerator < 1 || $numerator > $denominator) {
            return false;
        }

        return $numerator === $denominator ? null : new self($numerator, $denominator);
    }

    public static function format(?int $numerator, ?int $denominator): ?string
    {
        return $numerator === null || $denominator === null ? null : $numerator . '/' . $denominator;
    }
}
