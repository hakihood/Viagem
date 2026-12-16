<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

/**
 * The totals of a selection: výměra, and základní cena podle BPEJ of the parcels that have one.
 *
 * @phpstan-import-type SelectedParcel from SelectedParcels
 */
final class Totals
{
    /**
     * @param list<SelectedParcel> $parcels
     * @return array{count: int, area: int, basePrice: float|null, undetermined: int} basePrice in Kč, null
     *     when no parcel has one, undetermined the number of parcels without one
     */
    public static function of(array $parcels): array
    {
        $prices = array_filter(
            array_map(static fn(array $parcel): ?float => $parcel['basePrice'], $parcels),
            static fn(?float $price): bool => $price !== null,
        );

        return [
            'count' => count($parcels),
            'area' => array_sum(array_map(static fn(array $parcel): int => $parcel['area'], $parcels)),
            'basePrice' => $prices === [] ? null : round(array_sum($prices), precision: 2),
            'undetermined' => count($parcels) - count($prices),
        ];
    }

    /**
     * @param list<SelectedParcel> $parcels
     * @return list<array{id: int, number: string, cadastralArea: string, area: int, basePrice: float|null}> the
     *     first parcels for a list on the screen, which would not show thousands of them
     */
    public static function listed(array $parcels): array
    {
        return array_map(
            static fn(array $parcel): array => [
                'id' => $parcel['id'],
                'number' => $parcel['label'],
                'cadastralArea' => $parcel['cadastralArea'],
                'area' => $parcel['area'],
                'basePrice' => $parcel['basePrice'],
            ],
            array_slice($parcels, offset: 0, length: 100),
        );
    }
}
