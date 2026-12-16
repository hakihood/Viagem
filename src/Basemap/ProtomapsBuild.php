<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use RuntimeException;

/**
 * The daily builds of the Protomaps basemap.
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
}
