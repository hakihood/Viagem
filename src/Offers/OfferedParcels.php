<?php

declare(strict_types=1);

namespace Viagem\Offers;

/**
 * Reads the parcels of a submitted nabídka k prodeji with their spoluvlastnický podíl.
 */
final class OfferedParcels
{
    /** More parcels than anyone selects by hand. */
    private const int MAX_PARCELS = 100;

    /**
     * @return non-empty-list<array{id: int, share: OwnershipShare|null}>|string the parcels, or the name of the invalid field
     */
    public static function read(mixed $items, SaleOffers $offers): array|string
    {
        if (!is_array($items) || $items === [] || count($items) > self::MAX_PARCELS || !array_is_list($items)) {
            return 'parcels';
        }

        $parcels = [];
        foreach ($items as $item) {
            $item = is_array($item) ? $item : [];
            $id = $item['id'] ?? null;
            if (!is_int($id) || $id < 1 || array_key_exists($id, $parcels)) {
                return 'parcels';
            }

            $share = OwnershipShare::parse($item['share'] ?? null);
            if ($share === false) {
                return 'share';
            }

            $parcels[$id] = ['id' => $id, 'share' => $share];
        }

        return $offers->unknownParcels(array_keys($parcels)) === [] ? array_values($parcels) : 'parcels';
    }
}
