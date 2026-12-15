<?php

declare(strict_types=1);

namespace Viagem\Offers;

/**
 * How Viagem reaches the majitel: an email, a phone or both.
 */
final readonly class Contact
{
    private function __construct(
        public ?string $email,
        public ?string $phone,
    ) {}

    /**
     * @return self|list<string> the contact, or the names of the invalid fields
     */
    public static function read(?string $email, ?string $phone): self|array
    {
        $invalid = [];
        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $invalid[] = 'email';
        }
        if ($phone !== null && !self::isPhone($phone)) {
            $invalid[] = 'phone';
        }
        if ($email === null && $phone === null) {
            $invalid[] = 'contact';
        }

        return $invalid === [] ? new self($email, $phone) : $invalid;
    }

    /** Digits with optional +, spaces, dashes and brackets, 9 to 15 digits as in E.164. */
    private static function isPhone(string $phone): bool
    {
        $digits = strlen(preg_replace('~\D~', replacement: '', subject: $phone) ?? '');

        return preg_match('~^\+?[\d\s()-]+$~', $phone) === 1 && $digits >= 9 && $digits <= 15;
    }
}
