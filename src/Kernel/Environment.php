<?php

declare(strict_types=1);

namespace Viagem\Kernel;

/**
 * The environment variables the app was booted with. Modules read their settings here
 * and not through getenv(), so tests can boot the app with their own.
 */
final readonly class Environment
{
    /**
     * @param array<string, string> $variables
     */
    public function __construct(
        private array $variables,
    ) {}

    /**
     * @return string the variable, or the default when it is missing or empty
     */
    public function get(string $name, string $default): string
    {
        $value = $this->variables[$name] ?? '';

        return $value === '' ? $default : $value;
    }
}
