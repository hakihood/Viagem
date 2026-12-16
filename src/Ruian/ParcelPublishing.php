<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Closure;
use DateTimeImmutable;
use Throwable;
use Viagem\Platform\Datasets;
use Viagem\Tiles\TileStore;

/**
 * Publishes a change of the parcels: everything that has to follow an import or a sync
 * from RÚIAN, in the one order that keeps the live tiles consistent (ADR 0008).
 */
final readonly class ParcelPublishing
{
    public function __construct(
        private RuianStore $store,
        private Datasets $datasets,
        private ParcelListeners $listeners,
        private TileStore $tiles,
    ) {}

    /**
     * Runs $work under the RÚIAN lock, then what derives from the parcels, the tiles and,
     * after the lock, the steps after publishing.
     *
     * @param Closure(): bool $work whether any parcel changed
     * @param Closure(string): void $log
     */
    public function publish(Closure $work, Closure $log): void
    {
        $published = $this->store->exclusively(function () use ($work, $log): bool {
            $tilesCurrent = $this->tilesCurrent();
            // Until the tiles are built, the next sync must not take them for current.
            $this->datasets->forget(RuianModule::TILES_DATASET);

            $changed = $work();
            if (!$changed && $tilesCurrent) {
                $this->recordTiles();
                $log('No parcel changed, the tiles stay as they are.');

                return false;
            }

            $this->listeners->parcelsChanged();
            $log(sprintf('%d tiles are live.', $this->tiles->rebuild()));
            $this->recordTiles();

            return true;
        });
        if (!$published) {
            return;
        }

        // Outside the lock: these steps come from the network and touch no parcels.
        foreach ($this->listeners->stepsAfterPublishing() as ['command' => $command, 'step' => $step]) {
            try {
                $line = $step();
                if ($line !== null) {
                    $log($line);
                }
            } catch (Throwable $exception) {
                // The parcels are live by then, so the old file stays until the next try.
                $log(sprintf(
                    '<error>What %1$s does failed after the parcels went live: %2$s Run %1$s later.</error>',
                    $command,
                    $exception->getMessage(),
                ));
            }
        }
    }

    /**
     * Runs $work while no import or sync runs, waiting for one that does.
     *
     * @template T
     * @param Closure(): T $work
     * @return T
     */
    public function exclusively(Closure $work): mixed
    {
        return $this->store->exclusively($work);
    }

    /**
     * Whether the live tiles were built from the data of the current RÚIAN date.
     */
    private function tilesCurrent(): bool
    {
        $tilesDay = $this->datasets->date(RuianModule::TILES_DATASET);

        return (
            $tilesDay instanceof DateTimeImmutable
            && $tilesDay->getTimestamp() === $this->datasets->date('ruian')?->getTimestamp()
        );
    }

    private function recordTiles(): void
    {
        $dataDay = $this->datasets->date('ruian');
        if ($dataDay instanceof DateTimeImmutable) {
            $this->datasets->record(RuianModule::TILES_DATASET, $dataDay);
        }
    }
}
