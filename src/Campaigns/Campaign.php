<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

/**
 * A kampaň with the parcels chosen for it.
 */
final readonly class Campaign
{
    /**
     * @param string $createdAt in UTC as ISO 8601
     * @param list<int> $parcelIds RÚIAN ids
     */
    public function __construct(
        public int $id,
        public string $createdAt,
        public array $parcelIds,
    ) {}
}
