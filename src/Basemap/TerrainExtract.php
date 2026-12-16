<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use Closure;
use DateTimeImmutable;
use RuntimeException;
use Viagem\Platform\Datasets;

/**
 * The terrain of the imported territory, cut out of the Mapterhorn archives. The tiles hold
 * heights in the terrarium encoding. The 3D map, the landing page and the 3D preview of
 * a parcel all read this one file.
 */
final readonly class TerrainExtract
{
    /**
     * A pixel of zoom 13 is about 6 m wide here. The source, DMR 4G of ČÚZK, has a point every
     * 5 m, so zoom 14 would make the file four times as large for almost no detail.
     */
    private const int MAX_ZOOM = 13;

    /**
     * @param Closure(): Datasets $datasets
     * @param string $directory where the web server finds terrain.pmtiles
     */
    public function __construct(
        private ExtractBounds $bounds,
        private Closure $datasets,
        private string $directory,
        private MapterhornArchives $archives,
    ) {}

    /**
     * Cuts the terrain again, unless the one there already fits the imported territory.
     *
     * @return string|null what was done, null when nothing is imported
     */
    public function refresh(): ?string
    {
        $bounds = $this->bounds->wanted();
        if ($bounds !== null && ExtractBounds::fit($this->target(), $bounds)) {
            return 'The terrain still fits the imported territory.';
        }

        return $this->extract();
    }

    /**
     * Cuts the terrain of the imported territory.
     *
     * @return string|null what was done, null when nothing is imported
     */
    public function extract(): ?string
    {
        $bounds = $this->bounds->wanted();
        if ($bounds === null) {
            return null;
        }
        $archives = $this->archives->covering($bounds, self::MAX_ZOOM);
        if ($archives === []) {
            throw new RuntimeException('Mapterhorn lists no terrain archive for the imported territory.');
        }
        if (!is_dir($this->directory)) {
            mkdir($this->directory, recursive: true);
        }

        $partial = $this->target() . '.partial';
        $parts = [];
        try {
            foreach ($archives as $index => $archive) {
                $parts[] = $part = sprintf('%s.%d', $partial, $index);
                Pmtiles::extract($archive, $part, $bounds, self::MAX_ZOOM);
            }
            Pmtiles::merge($parts, $partial);
        } finally {
            array_map(unlink(...), array_filter($parts, is_file(...)));
        }
        rename($partial, $this->target());

        $published = MapterhornArchives::published($archives[0]);
        if ($published instanceof DateTimeImmutable) {
            ($this->datasets)()->record('terrain', $published);
        }

        return sprintf(
            'The terrain from %s is in %s.',
            implode(' and ', array_map(basename(...), $archives)),
            $this->target(),
        );
    }

    private function target(): string
    {
        return $this->directory . '/terrain.pmtiles';
    }
}
