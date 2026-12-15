<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use RuntimeException;

/**
 * Reads what we need from a PMTiles archive, as the specification describes it:
 * https://github.com/protomaps/PMTiles/blob/main/spec/v3/spec.md
 */
final readonly class PmtilesArchive
{
    private const int HEADER_LENGTH = 127;

    private const int GZIP = 2;

    public function __construct(
        private string $path,
    ) {}

    /**
     * @return array<string, mixed> the JSON metadata
     */
    public function metadata(): array
    {
        $header = $this->header();
        /** @var array{offset: int<0, max>, length: int<0, max>} $location */
        $location = unpack('Poffset/Plength', $header, offset: 24);
        $json = (string) file_get_contents($this->path, offset: $location['offset'], length: $location['length']);
        if (ord($header[97]) === self::GZIP) {
            $json = (string) gzdecode($json);
        }

        /** @var array<string, mixed> */
        return json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
    }

    private function header(): string
    {
        $header = (string) file_get_contents($this->path, length: self::HEADER_LENGTH);
        if (strlen($header) !== self::HEADER_LENGTH || !str_starts_with($header, "PMTiles\x03")) {
            throw new RuntimeException(sprintf('%s is not a PMTiles archive of version 3.', $this->path));
        }

        return $header;
    }

    /**
     * @return array{float, float, float, float} west, south, east and north in degrees, from the header
     */
    public function bounds(): array
    {
        $header = $this->header();
        /** @var array{1: int, 2: int, 3: int, 4: int} $bounds */
        $bounds = unpack('l4', $header, offset: 102);

        return [$bounds[1] / 1e7, $bounds[2] / 1e7, $bounds[3] / 1e7, $bounds[4] / 1e7];
    }
}
