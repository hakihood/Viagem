<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use RuntimeException;

/**
 * The `pmtiles` command line tool, which cuts parts out of remote archives and joins archives.
 */
final class Pmtiles
{
    /**
     * Cuts the bounds out of an archive into a new PMTiles file.
     *
     * @param string $source URL or path of an archive
     * @param array{float, float, float, float} $bounds west, south, east and north in degrees
     * @param int|null $maxZoom leaves out closer zooms, null for all the archive has
     */
    public static function extract(string $source, string $target, array $bounds, ?int $maxZoom = null): void
    {
        $command = [
            'extract',
            $source,
            $target,
            '--bbox=' . implode(',', array_map(static fn(float $value): string => sprintf('%.6F', $value), $bounds)),
        ];
        if ($maxZoom !== null) {
            $command[] = '--maxzoom=' . $maxZoom;
        }
        self::run($command, $target);
    }

    /**
     * Joins archives that share no tile, such as those of different zooms, into a new file.
     *
     * @param non-empty-list<string> $sources paths
     */
    public static function merge(array $sources, string $target): void
    {
        self::run(['merge', ...$sources, $target], $target);
    }

    /**
     * @param non-empty-list<string> $arguments
     * @param string $target the file the command makes, deleted when it fails
     */
    private static function run(array $arguments, string $target): void
    {
        // pmtiles reports its progress at length, so the report goes to a file and not a pipe that could fill up.
        $log = tmpfile();
        $process = $log === false ? false : proc_open(['pmtiles', ...$arguments], [1 => $log, 2 => $log], $pipes);
        if ($log === false || $process === false) {
            throw new RuntimeException('Cannot start pmtiles.');
        }
        if (proc_close($process) !== 0) {
            rewind($log);
            if (is_file($target)) {
                unlink($target);
            }

            throw new RuntimeException(sprintf(
                'pmtiles %s failed: %s',
                $arguments[0],
                trim((string) stream_get_contents($log)),
            ));
        }
    }
}
