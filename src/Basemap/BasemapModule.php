<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use League\Route\Router;
use Override;
use PDO;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;
use Viagem\Kernel\Container;
use Viagem\Kernel\Environment;
use Viagem\Kernel\Module;
use Viagem\Platform\Datasets;
use Viagem\Ruian\AfterImport;

/**
 * The basemap under the parcels: an extract of the Protomaps basemap for the imported okres,
 * kept as a file that the web server hands out with range requests, so the map needs no
 * outside service. Every import from RÚIAN cuts it again when the territory changed.
 */
final class BasemapModule implements Module
{
    /** The web server serves this directory under /data, see docker/Caddyfile. */
    private const string DIRECTORY = '/app/data';

    #[Override]
    public function wire(Container $container): void
    {
        $container->set(BasemapExtract::class, static function (Container $c): BasemapExtract {
            $environment = $c->get(Environment::class);
            $source = $environment->get('BASEMAP_SOURCE', '');

            return new BasemapExtract(
                static fn(): PDO => $c->get(PDO::class),
                static fn(): Datasets => $c->get(Datasets::class),
                $environment->get('MAP_DATA_DIRECTORY', self::DIRECTORY),
                $source === '' ? null : $source,
            );
        });
        $container->get(AfterImport::class)->add(static function (OutputInterface $output) use ($container): void {
            try {
                $output->writeln((string) $container->get(BasemapExtract::class)->refresh());
            } catch (Throwable $exception) {
                // The import itself is done, the old basemap stays until the next try.
                $output->writeln(sprintf(
                    '<error>The basemap was not cut again: %s Run basemap:extract later.</error>',
                    $exception->getMessage(),
                ));
            }
        });
    }

    #[Override]
    public function routes(Router $router, Container $container): void {}

    #[Override]
    public function commands(Container $container): array
    {
        return [new ExtractCommand(static fn(): BasemapExtract => $container->get(BasemapExtract::class))];
    }

    #[Override]
    public function migrationsDirectory(): ?string
    {
        return null;
    }
}
