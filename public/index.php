<?php

declare(strict_types=1);

use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Viagem\Kernel\Application;

require __DIR__ . '/../vendor/autoload.php';

/*
 * FrankenPHP worker: the app is booted once and then handles requests in a loop.
 * Outside worker mode (for example php -S) it handles a single request.
 */
$app = Application::bootRegistered(getenv());
$factory = new Psr17Factory();
$requests = new ServerRequestCreator($factory, $factory, $factory, $factory);
$emitter = new SapiEmitter();

$handle = static function () use ($app, $requests, $emitter): void {
    $emitter->emit($app->handle($requests->fromGlobals()));
};

if (!function_exists('frankenphp_handle_request')) {
    $handle();

    return;
}

do {
    $keepRunning = frankenphp_handle_request($handle);
    gc_collect_cycles();
} while ($keepRunning);
