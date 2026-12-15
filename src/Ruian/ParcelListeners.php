<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Closure;

/**
 * What other modules derive from the parcels and must redo after every import or sync,
 * such as the links of parcels to díly půdních bloků. A module adds its listener in wire().
 */
final class ParcelListeners
{
    /** @var list<Closure(): void> */
    private array $listeners = [];

    /**
     * @param Closure(): void $listener
     */
    public function add(Closure $listener): void
    {
        $this->listeners[] = $listener;
    }

    public function parcelsChanged(): void
    {
        foreach ($this->listeners as $listener) {
            $listener();
        }
    }
}
