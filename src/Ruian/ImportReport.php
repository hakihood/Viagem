<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use DateTimeImmutable;

/**
 * What an import of one obec loaded.
 */
final readonly class ImportReport
{
    /**
     * @param string $municipality name of the obec
     * @param array<value-of<RuianTable>, int> $rows number of rows per table
     * @param int $roundedParcels parcels whose bonitované díly were adjusted by the rounding gap
     */
    public function __construct(
        public string $municipality,
        public DateTimeImmutable $datasetDate,
        public array $rows,
        public int $roundedParcels,
    ) {}

    public function count(RuianTable $table): int
    {
        return $this->rows[$table->value];
    }
}
