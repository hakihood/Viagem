<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use DateTimeImmutable;
use Generator;
use RuntimeException;

/**
 * Loads the monthly RÚIAN file of one obec: boundaries, parcels with bonitované díly and addresses.
 */
final readonly class RuianImporter
{
    public function __construct(
        private VfrSource $source,
        private RuianStore $store,
    ) {}

    public function importMunicipality(int $code, DateTimeImmutable $date): ImportReport
    {
        return $this->source->municipality($code, $date, function (VfrFile $file) use ($code): ImportReport {
            $name = '';
            $rounded = 0;
            $counts = $this->store->replaceMunicipality($code, self::rows($file, $code, $name, $rounded));

            return new ImportReport(
                municipality: $name,
                // Parcels come from ISKN, so this is the day the parcels are valid for.
                datasetDate: new DateTimeImmutable($file->header()->get('PlatnostDatK', 'ISKN')->text())->setTime(
                    hour: 0,
                    minute: 0,
                ),
                rows: $counts,
                roundedParcels: $rounded,
            );
        });
    }

    /**
     * @param-out string $name
     * @param-out int $rounded
     * @return Generator<int, RuianRow>
     */
    private static function rows(VfrFile $file, int $code, string &$name, int &$rounded): Generator
    {
        foreach ($file->records() as $record) {
            foreach (RowMapper::rows($record) as $row) {
                if ($row->table === RuianTable::Municipality) {
                    if ((int) $row->values[0] !== $code) {
                        throw new RuntimeException(sprintf('The file is for obec %s, not %d.', $row->values[0], $code));
                    }
                    $name = (string) $row->values[2];
                }
                if ($row->table === RuianTable::BpejPart && $row->values[4] !== 0) {
                    $rounded++;
                }

                yield $row;
            }
        }
        if ($name === '') {
            throw new RuntimeException('The file holds no obec.');
        }
    }
}
