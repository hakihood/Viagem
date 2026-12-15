<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use League\Route\Router;
use Symfony\Component\Console\Command\Command;

/**
 * A feature module. It plugs into the app through this interface only, so adding
 * one takes a single line in config/modules.php.
 */
interface Module
{
    /**
     * Wires the module's services into the container.
     */
    public function wire(Container $container): void;

    /**
     * Registers the module's HTTP routes. Every route lives under /api. Route to a
     * LazyHandler, so handlers are built on the first request and not at boot.
     */
    public function routes(Router $router, Container $container): void;

    /**
     * Returns the module's console commands. A command takes its services from the
     * container when it runs and not in its constructor, so building the console
     * (for example for `bin/console list`) never opens a database connection.
     *
     * @return list<Command> the module's console commands
     */
    public function commands(Container $container): array;

    /**
     * @return string|null the directory with the module's SQL migrations, named <YYYYMMDDHHMMSS>_<name>.sql
     */
    public function migrationsDirectory(): ?string;
}
