<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

/**
 * Reads the RÚIAN ids of selected parcels from a request.
 */
final class ParcelIds
{
    /** More than one majitel owns, and few enough to answer at once and to print. */
    public const int MAX = 10_000;

    /**
     * @param array<array-key, mixed> $body
     * @return list<int>|null the ids in "parcels", or null when it is no list of at most MAX ids
     */
    public static function read(array $body): ?array
    {
        $items = $body['parcels'] ?? null;
        if (!is_array($items) || count($items) > self::MAX) {
            return null;
        }

        $ids = [];
        foreach ($items as $id) {
            if (!is_int($id)) {
                return null;
            }

            $ids[] = $id;
        }

        return $ids;
    }
}
