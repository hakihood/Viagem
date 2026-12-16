<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use DateTimeImmutable;
use DateTimeZone;
use Viagem\Parcels\ParcelList;

/**
 * The message of a kampaň, written from one template. It never names a price, the offer comes
 * from a person.
 *
 * @phpstan-import-type SelectedParcel from ParcelList
 */
final class CampaignMessage
{
    /**
     * @param list<SelectedParcel> $parcels ordered by katastrální území
     * @param DateTimeImmutable $now the message carries this day in Czechia
     */
    public static function write(array $parcels, DateTimeImmutable $now): string
    {
        $areas = [];
        foreach ($parcels as $parcel) {
            $areas[$parcel['cadastralAreaCode']]['name'] = $parcel['cadastralArea'];
            $areas[$parcel['cadastralAreaCode']]['lines'][] = sprintf(
                '%s, výměra %s',
                $parcel['label'],
                self::squareMetres($parcel['area']),
            );
        }

        $paragraphs = [
            $now->setTimezone(new DateTimeZone('Europe/Prague'))->format('j. n. Y'),
            'Dobrý den,',
            'obracíme se na vás jako na majitele těchto parcel. Rádi bychom je od vás koupili. '
                . 'Jednat můžeme o celých parcelách i o spoluvlastnických podílech.',
            ...array_map(static fn(array $area): string => implode("\n", [
                'Katastrální území ' . $area['name'],
                ...$area['lines'],
            ]), array_values($areas)),
            sprintf(
                'Celkem %s, %s.',
                self::parcelCount(count($parcels)),
                self::squareMetres(array_sum(array_column($parcels, 'area'))),
            ),
            'Pokud o prodeji uvažujete, ozvěte se nám prosím. Připravíme vám konkrétní nabídku.',
            "S pozdravem\nViagem",
        ];

        return implode("\n\n", $paragraphs);
    }

    private static function squareMetres(int $area): string
    {
        return self::number($area) . "\u{A0}m²";
    }

    private static function parcelCount(int $count): string
    {
        return (
            self::number($count) . match (true) {
                $count === 1 => ' parcela',
                $count >= 2 && $count <= 4 => ' parcely',
                default => ' parcel',
            }
        );
    }

    private static function number(int $number): string
    {
        return number_format($number, decimals: 0, thousands_separator: "\u{A0}");
    }
}
