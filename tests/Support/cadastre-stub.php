<?php

declare(strict_types=1);

/*
 * Router of the stand in for the ČÚZK cadastre REST API, run by CadastreStub with the PHP
 * built in server. It answers with recorded responses or a bare status and never makes up
 * a body. Every request is logged, so tests see what the app sent.
 */

$directory = (string) getenv('CADASTRE_STUB_DIRECTORY');
/** @var string $uri */
$uri = $_SERVER['REQUEST_URI'];
$path = (string) parse_url($uri, PHP_URL_PATH);

file_put_contents(
    $directory . '/requests.jsonl',
    json_encode([
        'path' => $path,
        'query' => $_GET,
        'apiKey' => $_SERVER['HTTP_APIKEY'] ?? null,
    ], JSON_THROW_ON_ERROR)
        . "\n",
    FILE_APPEND | LOCK_EX,
);

/** @var array<string, array{status: int, recording: string|null, delay: float}> $answers */
$answers = json_decode((string) file_get_contents($directory . '/answers.json'), associative: true);
$answer = $answers[$path] ?? ['status' => 404, 'recording' => null, 'delay' => 0.0];

usleep((int) ($answer['delay'] * 1_000_000));

if ($answer['recording'] === null) {
    http_response_code($answer['status']);

    return true;
}

[$head, $body] = explode("\n\n", (string) file_get_contents($answer['recording']), limit: 2);
$lines = explode("\n", $head);
http_response_code((int) explode(' ', $lines[0])[1]);
foreach (array_slice($lines, offset: 1) as $header) {
    header($header);
}
echo $body;

return true;
