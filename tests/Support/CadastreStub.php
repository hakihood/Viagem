<?php

declare(strict_types=1);

namespace Viagem\Tests\Support;

use RuntimeException;

/**
 * A local stand in for the ČÚZK cadastre REST API on the PHP built in server. It replays
 * recorded responses from tests/Fixtures/cadastre or answers with a bare status code.
 */
final class CadastreStub
{
    /** @var array<string, array{status: int, recording: string|null, delay: float}> */
    private array $answers = [];

    /** @var resource */
    private $server;

    private static ?self $current = null;

    private function __construct(
        private readonly string $directory,
        public readonly string $url,
    ) {}

    public static function start(): self
    {
        $directory = sprintf('%s/cadastre-stub-%s', sys_get_temp_dir(), bin2hex(random_bytes(6)));
        mkdir($directory);
        $port = self::freePort();
        $stub = new self($directory, sprintf('http://127.0.0.1:%d', $port));
        $stub->write();

        $server = proc_open(
            [PHP_BINARY, '-S', sprintf('127.0.0.1:%d', $port), __DIR__ . '/cadastre-stub.php'],
            [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            env_vars: [...getenv(), 'CADASTRE_STUB_DIRECTORY' => $directory, 'PHP_CLI_SERVER_WORKERS' => '2'],
        );
        if ($server === false) {
            throw new RuntimeException('Cannot start the cadastre stub.');
        }
        $stub->server = $server;
        self::$current = $stub;
        $stub->waitUntilListening($port);
        // Forget the probes of the wait.
        if (is_file($directory . '/requests.jsonl')) {
            unlink($directory . '/requests.jsonl');
        }

        return $stub;
    }

    /**
     * The stub started last.
     */
    public static function current(): self
    {
        if (!self::$current instanceof self) {
            throw new RuntimeException('No cadastre stub is running.');
        }

        return self::$current;
    }

    public function stop(): void
    {
        proc_terminate($this->server);
        proc_close($this->server);
        $files = glob($this->directory . '/*');
        array_map(unlink(...), $files === false ? [] : $files);
        rmdir($this->directory);
    }

    /**
     * Answers requests to $path with a recorded response from tests/Fixtures/cadastre.
     */
    public function replay(string $path, string $recording, float $delay = 0.0): void
    {
        $file = __DIR__ . '/../Fixtures/cadastre/' . $recording;
        if (!is_file($file)) {
            throw new RuntimeException(sprintf('%s is not recorded.', $recording));
        }
        $this->answers[$path] = ['status' => 0, 'recording' => $file, 'delay' => $delay];
        $this->write();
    }

    /**
     * Answers requests to $path with a status code and an empty body.
     */
    public function status(string $path, int $status, float $delay = 0.0): void
    {
        $this->answers[$path] = ['status' => $status, 'recording' => null, 'delay' => $delay];
        $this->write();
    }

    /**
     * @return list<array{path: string, query: array<string, string>, apiKey: string|null}> what the app requested, in order
     */
    public function requests(): array
    {
        $log = $this->directory . '/requests.jsonl';
        if (!is_file($log)) {
            return [];
        }

        $lines = file($log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        /** @var list<array{path: string, query: array<string, string>, apiKey: string|null}> */
        return array_map(
            static fn(string $line): mixed => json_decode($line, associative: true, flags: JSON_THROW_ON_ERROR),
            $lines === false ? [] : $lines,
        );
    }

    private function write(): void
    {
        file_put_contents(
            $this->directory . '/answers.json',
            json_encode((object) $this->answers, JSON_THROW_ON_ERROR),
        );
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            throw new RuntimeException('No free port.');
        }
        $name = (string) stream_socket_get_name($socket, remote: false);
        fclose($socket);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }

    private function waitUntilListening(int $port): void
    {
        for ($attempt = 0; $attempt < 100; $attempt++) {
            // curl reports a refused connection as a result, not as a PHP warning.
            $probe = curl_init(sprintf('http://127.0.0.1:%d/', $port));
            if ($probe === false) {
                throw new RuntimeException('Cannot start curl.');
            }
            curl_setopt_array($probe, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT_MS => 100]);
            if (curl_exec($probe) !== false) {
                return;
            }
            usleep(50_000);
        }
        throw new RuntimeException('The cadastre stub did not start.');
    }
}
