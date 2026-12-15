<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

use League\Route\Router;
use Override;
use Viagem\Kernel\Container;
use Viagem\Kernel\Module;

/**
 * The cadastre gateway (ADR 0002). For now always the link only implementation,
 * the REST API variant with a key from the environment comes with its own ticket.
 */
final class CadastreModule implements Module
{
    #[Override]
    public function wire(Container $container): void
    {
        $container->set(CadastreGateway::class, static fn(): CadastreGateway => new LinkOnlyCadastre());
    }

    #[Override]
    public function routes(Router $router, Container $container): void {}

    #[Override]
    public function commands(Container $container): array
    {
        return [];
    }

    #[Override]
    public function migrationsDirectory(): ?string
    {
        return null;
    }
}
