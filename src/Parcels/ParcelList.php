<?php

declare(strict_types=1);

namespace Viagem\Parcels;

/**
 * The parcels of a list that we know, and how many of the asked ones the cadastre cancelled.
 * A cancelled parcel is in no total.
 *
 * label is the parcelní číslo as people write it, for example "st. 11/4", basePrice the
 * základní cena podle BPEJ in Kč, null when it cannot be determined, and status a value of
 * AcquisitionStatus.
 *
 * @phpstan-type SelectedParcel array{
 *     id: int,
 *     label: string,
 *     number: int,
 *     subdivision: int|null,
 *     cadastralArea: string,
 *     cadastralAreaCode: int,
 *     municipality: string,
 *     area: int,
 *     landType: string,
 *     basePrice: float|null,
 *     status: string|null,
 * }
 */
final readonly class ParcelList
{
    /**
     * @param list<SelectedParcel> $parcels by katastrální území and parcelní číslo
     * @param int $cancelled unique ids asked for that we do not know
     */
    public function __construct(
        public array $parcels,
        public int $cancelled,
    ) {}

    /**
     * The totals: výměra, and základní cena podle BPEJ of the parcels that have one.
     *
     * @return array{count: int, area: int, basePrice: float|null, undetermined: int} basePrice in Kč, null
     *     when no parcel has one, undetermined the number of parcels without one
     */
    public function totals(): array
    {
        $prices = array_filter(
            array_column($this->parcels, 'basePrice'),
            static fn(?float $price): bool => $price !== null,
        );

        return [
            'count' => count($this->parcels),
            'area' => array_sum(array_column($this->parcels, 'area')),
            'basePrice' => $prices === [] ? null : round(array_sum($prices), precision: 2),
            'undetermined' => count($this->parcels) - count($prices),
        ];
    }

    /**
     * @return float|null the base price of a known parcel, null when it has none or is unknown
     */
    public function basePrice(int $id): ?float
    {
        foreach ($this->parcels as $parcel) {
            if ($parcel['id'] === $id) {
                return $parcel['basePrice'];
            }
        }

        return null;
    }

    /**
     * @return list<array{id: int, number: string, cadastralArea: string, area: int, basePrice: float|null}> the
     *     first parcels for a list on the screen, which would not show thousands of them
     */
    public function listed(): array
    {
        return array_map(
            static fn(array $parcel): array => [
                'id' => $parcel['id'],
                'number' => $parcel['label'],
                'cadastralArea' => $parcel['cadastralArea'],
                'area' => $parcel['area'],
                'basePrice' => $parcel['basePrice'],
            ],
            array_slice($this->parcels, offset: 0, length: 100),
        );
    }
}
