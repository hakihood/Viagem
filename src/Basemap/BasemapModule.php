<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Kernel\Container;
use Viagem\Kernel\Environment;
use Viagem\Kernel\Module;
use Viagem\Platform\Datasets;

/**
 * The basemap under the parcels: an extract of the Protomaps basemap for the imported okres,
 * kept as a file that the web server hands out with range requests, so the map needs no
 * outside service.
 */
final class BasemapModule implements Module
{
    /** The web server serves this directory under /data, see docker/Caddyfile. */
    private const string DIRECTORY = '/app/data';

    #[Override]
    public function wire(Container $container): void {}

    #[Override]
    public function routes(Router $router, Container $container): void {}

    #[Override]
    public function commands(Container $container): array
    {
        return [
            new ExtractCommand(
                static fn(): PDO => $container->get(PDO::class),
                static fn(): Datasets => $container->get(Datasets::class),
                $container->get(Environment::class)->get('MAP_DATA_DIRECTORY', self::DIRECTORY),
            ),
        ];
    }

    #[Override]
    public function migrationsDirectory(): ?string
    {
        return null;
    }
}
