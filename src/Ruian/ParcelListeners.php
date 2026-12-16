<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Closure;

/**
 * What other modules do when the parcels change, after every import and every sync that
 * changes them. A module adds its listener in wire(); ParcelPublishing runs them.
 */
final class ParcelListeners
{
    /** @var list<Closure(): void> */
    private array $derived = [];

    /** @var list<array{command: string, step: Closure(): ?string}> */
    private array $afterPublishing = [];

    /**
     * Data derived from the parcels, such as the links of parcels to díly půdních bloků.
     * They are redone under the RÚIAN lock before the tiles are built, and a failure fails the run.
     *
     * @param Closure(): void $listener
     */
    public function derive(Closure $listener): void
    {
        $this->derived[] = $listener;
    }

    /**
     * A step once the new parcels and their tiles are live, such as cutting the basemap.
     * It runs outside the lock. A failure is reported and the run goes on.
     *
     * @param string $command the console command that does the step by hand
     * @param Closure(): ?string $step returns a line for the output, if any
     */
    public function afterPublishing(string $command, Closure $step): void
    {
        $this->afterPublishing[] = ['command' => $command, 'step' => $step];
    }

    public function parcelsChanged(): void
    {
        foreach ($this->derived as $listener) {
            $listener();
        }
    }

    /**
     * @return list<array{command: string, step: Closure(): ?string}>
     */
    public function stepsAfterPublishing(): array
    {
        return $this->afterPublishing;
    }
}
