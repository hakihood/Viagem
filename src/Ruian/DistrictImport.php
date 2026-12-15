<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Closure;
use DateTimeImmutable;
use Viagem\Platform\Datasets;

/**
 * The full import: the monthly files of every obec in an okres, or of single obce.
 */
final readonly class DistrictImport
{
    public function __construct(
        private DistrictCatalogue $catalogue,
        private RuianImporter $importer,
        private Datasets $datasets,
    ) {}

    /**
     * @param list<int> $municipalities the obce to import, none for every obec of the okres
     * @param DateTimeImmutable $date the last day of a month
     * @param Closure(string): void $log
     */
    public function run(int $district, array $municipalities, DateTimeImmutable $date, Closure $log): void
    {
        if ($municipalities === []) {
            $municipalities = $this->catalogue->municipalities($district);
            $log(sprintf('Okres %d: %d obce', $district, count($municipalities)));
        }

        foreach ($municipalities as $code) {
            $report = $this->importer->importMunicipality($code, $date);
            $log(sprintf(
                '%s: %d parcels, %d addresses, %d cadastral areas, data as of %s, rounding gap closed on %d parcels',
                $report->municipality,
                $report->count(RuianTable::Parcel),
                $report->count(RuianTable::AddressPoint),
                $report->count(RuianTable::CadastralArea),
                $report->datasetDate->format('Y-m-d'),
                $report->roundedParcels,
            ));
            $this->datasets->record('ruian', $report->datasetDate);
        }
    }
}
