<?php

declare(strict_types=1);

namespace Viagem\Tests\Support\LaterProbeModule;

use League\Route\Router;
use Override;
use Viagem\Kernel\Container;
use Viagem\Kernel\Module;

/**
 * A test module whose migration builds on ProbeModule's, to prove ordering by timestamp.
 */
final class LaterProbeModule implements Module
{
    #[Override]
    public function wire(Container $container): void {}

    #[Override]
    public function routes(Router $router, Container $container): void {}

    #[Override]
    public function commands(Container $container): array
    {
        return [];
    }

    #[Override]
    public function migrationsDirectory(): string
    {
        return __DIR__ . '/migrations';
    }
}
