<?php

declare(strict_types=1);

namespace Viagem\Overlays;

/**
 * The importers of the three overlays, built together when the import runs.
 */
final readonly class Importers
{
    public function __construct(
        public LpisImporter $lpis,
        public FloodZoneImporter $floodZones,
        public ProtectedAreaImporter $protectedAreas,
    ) {}
}
