<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use RuntimeException;

/**
 * The daily builds of the Protomaps basemap and `pmtiles extract`, which cuts a part out of one.
 */
final class ProtomapsBuild
{
    /** The list of daily Protomaps builds, the newest last. */
    private const string BUILDS = 'https://build-metadata.protomaps.dev/builds.json';

    private const string BUILD = 'https://build.protomaps.com/%s';

    /**
     * @return string the URL of the newest daily build
     */
    public static function newest(): string
    {
        $json = file_get_contents(self::BUILDS);
        if ($json === false) {
            throw new RuntimeException(sprintf('Cannot read the list of Protomaps builds from %s.', self::BUILDS));
        }
        /** @var list<array{key: string}> $builds */
        $builds = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        $newest = end($builds);
        if ($newest === false) {
            throw new RuntimeException('Protomaps lists no builds.');
        }

        return sprintf(self::BUILD, $newest['key']);
    }

    /**
     * Cuts the bounds out of a build into a new PMTiles file.
     *
     * @param string $source URL or path of a build
     * @param array{float, float, float, float} $bounds west, south, east and north in degrees
     */
    public static function extract(string $source, string $target, array $bounds): void
    {
        $command = [
            'pmtiles',
            'extract',
            $source,
            $target,
            '--bbox=' . implode(',', array_map(static fn(float $value): string => sprintf('%.6F', $value), $bounds)),
        ];
        // pmtiles reports its progress at length, so the report goes to a file and not a pipe that could fill up.
        $log = tmpfile();
        $process = $log === false ? false : proc_open($command, [1 => $log, 2 => $log], $pipes);
        if ($log === false || $process === false) {
            throw new RuntimeException('Cannot start pmtiles.');
        }
        if (proc_close($process) !== 0) {
            rewind($log);
            if (is_file($target)) {
                unlink($target);
            }

            throw new RuntimeException(sprintf('pmtiles extract failed: %s', trim((string) stream_get_contents($log))));
        }
    }
}
