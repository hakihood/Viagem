<?php

declare(strict_types=1);

namespace Viagem\Tiles;

use Closure;
use PDO;
use RuntimeException;
use Throwable;
use Viagem\Kernel\DatabaseConfig;

/**
 * Runs jobs in parallel processes, each with its own database connection. Only for
 * console commands, never inside the web server's worker.
 */
final readonly class ForkedWorkers
{
    private const string DONE = 'done';

    private const int A_DAY = 86_400;

    public function __construct(
        private DatabaseConfig $database,
        private int $count,
    ) {}

    /**
     * Deals the jobs out to the workers in turn, so put the heavy ones first.
     *
     * @template T
     * @param list<T> $jobs
     * @param Closure(PDO): (Closure(T): void) $start called once in every worker, returns what does one job
     * @throws RuntimeException when any worker fails
     */
    public function run(array $jobs, Closure $start): void
    {
        $workers = [];
        for ($index = 0; $index < min($this->count, count($jobs)); $index++) {
            [$ours, $theirs] = self::socketPair();
            $process = pcntl_fork();
            if ($process === -1) {
                throw new RuntimeException('Cannot start a worker process.');
            }
            if ($process === 0) {
                $this->work($jobs, $index, $start, $theirs);
            }
            fclose($theirs);
            // A worker reports only at its end, which on a whole okres comes long after the
            // default socket timeout.
            stream_set_timeout($ours, seconds: self::A_DAY);
            $workers[$process] = $ours;
        }

        $failures = [];
        foreach ($workers as $process => $socket) {
            $message = stream_get_contents($socket);
            pcntl_waitpid($process, $status);
            /** @var int $status */
            if ($message !== self::DONE) {
                $failures[] =
                    $message === '' || $message === false
                        ? sprintf('A worker process died with %s.', self::cause($status))
                        : $message;
            }
        }
        if ($failures !== []) {
            throw new RuntimeException($failures[0]);
        }
    }

    /**
     * The life of one worker. It never returns: the process kills itself, because a normal
     * exit would run the parent's shutdown code and close the parent's database connection.
     *
     * @template T
     * @param list<T> $jobs
     * @param Closure(PDO): (Closure(T): void) $start
     * @param resource $parent
     */
    private function work(array $jobs, int $index, Closure $start, mixed $parent): never
    {
        try {
            $do = $start($this->database->connect());
            for ($job = $index; $job < count($jobs); $job += $this->count) {
                $do($jobs[$job]);
            }
            fwrite($parent, self::DONE);
        } catch (Throwable $exception) {
            fwrite($parent, $exception->getMessage());
        }

        posix_kill(posix_getpid(), SIGKILL);
        exit();
    }

    private static function cause(int $status): string
    {
        return pcntl_wifsignaled($status)
            ? sprintf('signal %d', pcntl_wtermsig($status))
            : sprintf('exit code %d', pcntl_wexitstatus($status));
    }

    /**
     * @return array{resource, resource}
     */
    private static function socketPair(): array
    {
        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        if ($pair === false) {
            throw new RuntimeException('Cannot open a socket to a worker process.');
        }

        return [$pair[0], $pair[1]];
    }
}
