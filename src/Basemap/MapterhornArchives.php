<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use DateTimeImmutable;
use RuntimeException;

/**
 * The terrain archives of Mapterhorn: one of the whole planet up to zoom 12 and many for
 * parts of the world from zoom 13 on, listed in download_urls.json. See
 * https://mapterhorn.com/data-access
 */
final readonly class MapterhornArchives
{
    public const string DOWNLOADS = 'https://download.mapterhorn.com';

    /**
     * @param string $source URL or directory with download_urls.json and the archives
     */
    public function __construct(
        private string $source,
    ) {}

    /**
     * @param array{float, float, float, float} $bounds west, south, east and north in degrees
     * @param int $maxZoom archives that begin closer are left out
     * @return list<string> URLs or paths of the archives that cover some of the bounds
     */
    public function covering(array $bounds, int $maxZoom): array
    {
        [$west, $south, $east, $north] = $bounds;
        $path = $this->source . '/download_urls.json';
        $json = str_contains($path, '://') || is_file($path) ? file_get_contents($path) : false;
        if ($json === false) {
            throw new RuntimeException(sprintf('Cannot read the list of terrain archives at %s.', $path));
        }
        /** @var array{items: list<array{name: string, min_lon: float, min_lat: float, max_lon: float, max_lat: float, min_zoom: int}>} $list */
        $list = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);

        $archives = [];
        foreach ($list['items'] as $item) {
            $overlaps =
                $item['min_lon'] < $east
                && $item['max_lon'] > $west
                && $item['min_lat'] < $north
                && $item['max_lat'] > $south;
            if ($overlaps && $item['min_zoom'] <= $maxZoom) {
                $archives[] = $this->source . '/' . $item['name'];
            }
        }

        return $archives;
    }

    /**
     * @return DateTimeImmutable|null when Mapterhorn published the archive, null for a local copy
     */
    public static function published(string $archive): ?DateTimeImmutable
    {
        if (!str_starts_with($archive, 'https://')) {
            return null;
        }
        $headers = get_headers($archive, associative: true, context: stream_context_create([
            'http' => ['method' => 'HEAD'],
        ]));
        $modified = $headers === false ? null : array_change_key_case($headers, CASE_LOWER)['last-modified'] ?? null;

        return is_string($modified) ? new DateTimeImmutable($modified) : null;
    }
}
