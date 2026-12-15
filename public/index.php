<?php

declare(strict_types=1);

use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Viagem\Kernel\Application;
use Viagem\Kernel\Json;

require __DIR__ . '/../vendor/autoload.php';

/*
 * FrankenPHP worker: the app is booted once and then handles requests in a loop.
 * Outside worker mode (for example php -S) it handles a single request.
 */
$app = Application::bootRegistered(getenv());
$factory = new Psr17Factory();
$requests = new ServerRequestCreator($factory, $factory, $factory, $factory);
$emitter = new SapiEmitter();

// After a database error the worker stops, so FrankenPHP starts a fresh one that
// connects again, for example once the database is back after a restart.
$databaseFailed = false;

$handle = static function () use ($app, $requests, $emitter, &$databaseFailed): void {
    try {
        $response = $app->handle($requests->fromGlobals());
    } catch (Throwable $exception) {
        error_log((string) $exception);
        $databaseFailed = $exception instanceof PDOException;
        $response = Json::response(['error' => 'internal_error'], 500);
    }

    $emitter->emit($response);
};

if (!function_exists('frankenphp_handle_request')) {
    $handle();

    return;
}

do {
    $keepRunning = frankenphp_handle_request($handle);
    gc_collect_cycles();
} while ($keepRunning && !$databaseFailed);
