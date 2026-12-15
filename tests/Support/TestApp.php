<?php

declare(strict_types=1);

namespace Viagem\Tests\Support;

use Viagem\Kernel\Application;
use Viagem\Kernel\Module;
use Viagem\Kernel\RegisteredModules;

/**
 * Boots the real composition root for in process HTTP and console tests.
 */
final class TestApp
{
    /**
     * @param list<Module>|null $modules the registered modules, by default those in config/modules.php
     */
    public static function boot(?array $modules = null): Application
    {
        return Application::boot(getenv(), $modules ?? RegisteredModules::load());
    }
}
