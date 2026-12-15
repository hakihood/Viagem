<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use Generator;
use RuntimeException;

/**
 * The open data WFS of AOPK ČR, or a directory with one recorded GeoJSON response per
 * feature type, named <feature type>.json.
 */
final readonly class ProtectedAreaSource
{
    public const string AOPK = 'https://gis.nature.cz/arcgis/services/Aplikace/Opendata/MapServer/WFSServer';

    /** Features per request. The server pages with count and startIndex (ImplementsResultPaging). */
    private const int PAGE = 1_000;

    /**
     * @param string $location the WFS URL or a directory
     */
    public function __construct(
        private string $location,
    ) {}

    /**
     * @param string $type the feature type without its namespace, for example "Ptaci_oblasti"
     * @param array{float, float, float, float} $box S-JTSK
     * @return Generator<int, array{geometry: array<string, mixed>, properties: array<string, mixed>}>
     *     GeoJSON features in S-JTSK whose bounding box meets the box
     */
    public function features(string $type, array $box): Generator
    {
        if (is_dir($this->location)) {
            yield from self::decode((string) file_get_contents(sprintf('%s/%s.json', $this->location, $type)));

            return;
        }

        for ($start = 0;; $start += self::PAGE) {
            $features = self::decode(self::fetch($this->url($type, $box, $start)));
            yield from $features;
            if (count($features) < self::PAGE) {
                return;
            }
        }
    }

    /**
     * @param array{float, float, float, float} $box
     */
    private function url(string $type, array $box, int $start): string
    {
        $crs = 'urn:ogc:def:crs:EPSG::5514';

        return (
            $this->location
            . '?'
            . http_build_query([
                'service' => 'WFS',
                'version' => '2.0.0',
                'request' => 'GetFeature',
                'typeNames' => 'Aplikace_Opendata:' . $type,
                'outputFormat' => 'GEOJSON',
                'srsName' => $crs,
                'count' => self::PAGE,
                'startIndex' => $start,
                'bbox' => sprintf('%F,%F,%F,%F,%s', ...[...$box, $crs]),
            ])
        );
    }

    /**
     * @return list<array{geometry: array<string, mixed>, properties: array<string, mixed>}>
     */
    private static function decode(string $json): array
    {
        /** @var array{features?: list<array{geometry: array<string, mixed>, properties: array<string, mixed>}>} $collection */
        $collection = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        if (!array_key_exists('features', $collection)) {
            throw new RuntimeException('The WFS of AOPK ČR answered with no features.');
        }

        return $collection['features'];
    }

    private static function fetch(string $url): string
    {
        $request = curl_init($url);
        if ($request === false) {
            throw new RuntimeException(sprintf('Cannot start the request to %s.', $url));
        }
        curl_setopt_array($request, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FAILONERROR => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 600,
        ]);
        $body = curl_exec($request);
        if (!is_string($body)) {
            throw new RuntimeException(sprintf('Cannot fetch %s: %s', $url, curl_error($request)));
        }

        return $body;
    }
}
