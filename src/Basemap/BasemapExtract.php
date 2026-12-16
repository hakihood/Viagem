<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use Closure;
use DateTimeImmutable;
use Viagem\Platform\Datasets;

/**
 * The basemap of the imported territory, cut out of a Protomaps build with `pmtiles extract`.
 * The web server hands the file out as it is, the browser reads it with range requests.
 */
final readonly class BasemapExtract
{
    /**
     * @param Closure(): Datasets $datasets
     * @param string $directory where the web server finds basemap.pmtiles
     * @param string|null $source URL or path of a Protomaps build, null for the newest daily build
     */
    public function __construct(
        private ExtractBounds $bounds,
        private Closure $datasets,
        private string $directory,
        private ?string $source,
    ) {}

    /**
     * Cuts the basemap again, unless the one there already fits the imported territory.
     *
     * @return string|null what was done, null when nothing is imported
     */
    public function refresh(): ?string
    {
        $bounds = $this->bounds->wanted();
        if ($bounds === null) {
            return null;
        }
        if (ExtractBounds::fit($this->target(), $bounds)) {
            return 'The basemap still fits the imported territory.';
        }

        return $this->extract($this->source);
    }

    /**
     * Cuts the basemap of the imported territory.
     *
     * @param string|null $source URL or path of a Protomaps build, null for the configured one
     * @return string|null what was done, null when nothing is imported
     */
    public function extract(?string $source = null): ?string
    {
        $bounds = $this->bounds->wanted();
        if ($bounds === null) {
            return null;
        }
        $source ??= $this->source ?? ProtomapsBuild::newest();

        if (!is_dir($this->directory)) {
            mkdir($this->directory, recursive: true);
        }
        $target = $this->target();
        $partial = $target . '.partial';
        Pmtiles::extract($source, $partial, $bounds);
        $metadata = new PmtilesArchive($partial)->metadata();
        rename($partial, $target);

        $osm = $metadata['planetiler:osm:osmosisreplicationtime'] ?? null;
        if (is_string($osm)) {
            ($this->datasets)()->record('basemap', new DateTimeImmutable($osm)->setTime(hour: 0, minute: 0));
        }

        return sprintf(
            'The basemap of %s with OpenStreetMap data of %s is in %s.',
            implode(', ', array_map(static fn(float $value): string => sprintf('%.4F', $value), $bounds)),
            is_string($osm) ? $osm : 'an unknown date',
            $target,
        );
    }

    private function target(): string
    {
        return $this->directory . '/basemap.pmtiles';
    }
}
