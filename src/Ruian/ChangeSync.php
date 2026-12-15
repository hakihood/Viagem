<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Closure;
use DateTimeImmutable;
use RuntimeException;
use Viagem\Kernel\Clock;
use Viagem\Platform\Datasets;

/**
 * Keeps the parcels current with the daily change files of ČÚZK (ADR 0008).
 *
 * The day of the imported data is the day of the RÚIAN dataset: the last day of the month
 * after a full import, the day of the last change file after a sync. The next change file
 * chains on when its PredchoziSoubor is not newer than that day. A newer one means a file
 * in between is missing, and only a full import can make up for it.
 */
final readonly class ChangeSync
{
    public function __construct(
        private VfrSource $source,
        private RuianStore $store,
        private DistrictImport $import,
        private Datasets $datasets,
        private Clock $clock,
    ) {}

    /**
     * Applies every change file since the day of the imported data, after a full import of
     * the okres when one is asked for or needed.
     *
     * @param Closure(string): void $log
     * @return bool whether any parcel changed, so that what derives from them is due
     */
    public function run(int $district, SyncMode $mode, Closure $log): bool
    {
        $today = $this->clock->now()->setTime(hour: 0, minute: 0);
        $dataDay = $this->datasets->date('ruian');
        $imported = $mode === SyncMode::AfterFullImport || $this->needsFullImport($dataDay, $today, $log);
        if ($imported || !$dataDay instanceof DateTimeImmutable) {
            $dataDay = $this->fullImport($district, $today, $log);
            $imported = true;
        }

        $changed = $imported;
        for ($day = $dataDay->modify('+1 day'); $day <= $today; $day = $day->modify('+1 day')) {
            $counts = $this->source->changes($day, fn(VfrFile $file): ChangeCounts|false => $this->apply(
                new ChangeFile($file),
                $dataDay,
            ));
            if ($counts === null) {
                // No changes that day, or the file of today is not out yet.
                continue;
            }
            if ($counts === false) {
                if ($imported) {
                    throw new RuntimeException(sprintf(
                        '%s does not chain on from the full import.',
                        VfrSource::changeFileName($day),
                    ));
                }
                $log(sprintf(
                    '%s does not chain on from %s, a change file is missing.',
                    VfrSource::changeFileName($day),
                    $dataDay->format('Y-m-d'),
                ));
                $dataDay = $this->fullImport($district, $today, $log);
                $day = $dataDay;
                $imported = true;
                $changed = true;
                continue;
            }

            $log(sprintf(
                '%s: %d parcels added, %d updated, %d deleted',
                VfrSource::changeFileName($day),
                $counts->added,
                $counts->updated,
                $counts->deleted,
            ));
            $dataDay = $day;
            $this->datasets->record('ruian', $dataDay);
            $changed = $changed || $counts->any();
        }

        return $changed;
    }

    /**
     * @param Closure(string): void $log
     */
    private function needsFullImport(?DateTimeImmutable $dataDay, DateTimeImmutable $today, Closure $log): bool
    {
        if (!$dataDay instanceof DateTimeImmutable) {
            return true;
        }
        // The next file would be older than ČÚZK serves (FAQ VFR, question 17). Without this
        // the chain would find the gap too, after asking for every day since.
        if ($dataDay->modify('+1 day') >= $today->modify('first day of previous month')) {
            return false;
        }
        $log(sprintf('The data of %s are older than the change files ČÚZK still serves.', $dataDay->format('Y-m-d')));

        return true;
    }

    /**
     * @return ChangeCounts|false false when the file does not chain on from $dataDay
     */
    private function apply(ChangeFile $file, DateTimeImmutable $dataDay): ChangeCounts|false
    {
        if ($file->previousDay() > $dataDay) {
            return false;
        }

        return $this->store->applyChanges($file->parcels($this->store->cadastralAreas()), $file->deletedParcels());
    }

    /**
     * @param Closure(string): void $log
     * @return DateTimeImmutable the day of the imported data
     */
    private function fullImport(int $district, DateTimeImmutable $today, Closure $log): DateTimeImmutable
    {
        $this->import->run($district, [], $today->modify('last day of previous month'), $log);

        return (
            $this->datasets->date('ruian') ?? throw new RuntimeException('The full import recorded no dataset date.')
        );
    }
}
