<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use League\Route\Http\Exception\MethodNotAllowedException;
use League\Route\Http\Exception\NotFoundException;
use League\Route\Router;
use Override;
use PDO;
use Pdo\Pgsql;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\Console\Application as Console;

/**
 * The composition root: builds every object of the app from the registered modules
 * and exposes the app's two outer interfaces, HTTP and the console.
 */
final readonly class Application implements RequestHandlerInterface
{
    /**
     * @param list<Module> $modules
     */
    private function __construct(
        private Container $container,
        private Router $router,
        private array $modules,
    ) {}

    /**
     * Boots the app with the modules registered in config/modules.php.
     *
     * @param array<string, string> $environment
     */
    public static function bootRegistered(array $environment): self
    {
        return self::boot($environment, RegisteredModules::load());
    }

    /**
     * @param array<string, string> $environment
     * @param list<Module> $modules
     * @param Clock|null $clock the current time, by default the system's
     */
    public static function boot(array $environment, array $modules, ?Clock $clock = null): self
    {
        $container = new Container();
        $clock ??= new SystemClock();
        $container->set(Clock::class, static fn(): Clock => $clock);
        $database = DatabaseConfig::fromEnvironment($environment);
        $container->set(DatabaseConfig::class, static fn(): DatabaseConfig => $database);
        $container->set(Environment::class, static fn(): Environment => new Environment($environment));
        // One shared connection. Pgsql is for bulk loading with COPY, everything else asks for PDO.
        $container->set(Pgsql::class, $database->connect(...));
        $container->set(PDO::class, static fn(Container $c): PDO => $c->get(Pgsql::class));

        $migrationDirectories = [];
        foreach ($modules as $module) {
            $module->wire($container);

            $directory = $module->migrationsDirectory();
            if ($directory !== null) {
                $migrationDirectories[] = $directory;
            }
        }

        $container->set(
            Migrator::class,
            static fn(Container $c): Migrator => new Migrator($c->get(PDO::class), $migrationDirectories),
        );

        $router = new Router();
        foreach ($modules as $module) {
            $module->routes($router, $container);
        }

        return new self($container, $router, $modules);
    }

    /**
     * Builds the console on demand, so the HTTP worker never creates command objects.
     * Building it never touches the database: commands take their services when they run.
     */
    public function console(): Console
    {
        $container = $this->container;
        $console = new Console('viagem');
        $console->setAutoExit(false);
        $console->addCommand(new MigrateCommand(static fn(): Migrator => $container->get(Migrator::class)));
        foreach ($this->modules as $module) {
            foreach ($module->commands($this->container) as $command) {
                $console->addCommand($command);
            }
        }

        return $console;
    }

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            return $this->router->dispatch($request);
        } catch (NotFoundException) {
            return Json::response(['error' => 'not_found'], 404);
        } catch (MethodNotAllowedException $exception) {
            $response = Json::response(['error' => 'method_not_allowed'], 405);
            foreach ($exception->getHeaders() as $name => $value) {
                $response = $response->withHeader($name, $value);
            }

            return $response;
        }
    }
}
