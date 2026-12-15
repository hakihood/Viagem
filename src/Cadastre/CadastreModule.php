<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

use League\Route\Router;
use Override;
use PDO;
use Viagem\Admin\AdminOnly;
use Viagem\Kernel\Clock;
use Viagem\Kernel\Container;
use Viagem\Kernel\Environment;
use Viagem\Kernel\Module;

/**
 * The cadastre gateway (ADR 0002): links to the cadastre for everyone, and for the admin
 * the list vlastnictví number and the plomby from the REST API when a key is configured.
 */
final class CadastreModule implements Module
{
    public const string API = 'https://api-kn.cuzk.gov.cz';

    /** What .env holds until a real key is filled in. It counts as no key. */
    public const string KEY_PLACEHOLDER = 'SEM_VLOZTE_KLIC';

    #[Override]
    public function wire(Container $container): void
    {
        $container->set(CadastreGateway::class, static function (Container $c): CadastreGateway {
            $environment = $c->get(Environment::class);
            $key = $environment->get('CADASTRE_API_KEY', '');
            if ($key === '' || $key === self::KEY_PLACEHOLDER) {
                return new LinkOnlyCadastre();
            }

            return new RestCadastre(
                new CadastreApi(
                    $environment->get('CADASTRE_API_URL', self::API),
                    $key,
                    (float) $environment->get('CADASTRE_API_TIMEOUT', '5'),
                ),
                new CadastreCache($c->get(PDO::class), $c->get(Clock::class)),
            );
        });
        $container->set(
            CadastreParcels::class,
            static fn(Container $c): CadastreParcels => new CadastreParcels($c->get(PDO::class)),
        );
        $container->set(
            CadastreLookupHandler::class,
            static fn(Container $c): CadastreLookupHandler => new CadastreLookupHandler(
                $c->get(CadastreParcels::class),
                $c->get(CadastreGateway::class),
            ),
        );
    }

    #[Override]
    public function routes(Router $router, Container $container): void
    {
        $router->get(
            '/api/admin/parcels/{id:number}/cadastre',
            new AdminOnly($container, CadastreLookupHandler::class),
        );
    }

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
