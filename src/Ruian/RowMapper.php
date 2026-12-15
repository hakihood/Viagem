<?php

declare(strict_types=1);

namespace Viagem\Ruian;

/**
 * Maps a VFR record to the rows it is stored as. Records we have no use for map to none.
 */
final class RowMapper
{
    /**
     * RÚIAN rounds the bonitované díly and the parcel separately, so their sum can miss the
     * parcel area by up to 2 m². A larger gap means a part of the parcel really has no BPEJ.
     */
    private const int MAX_ROUNDING_GAP = 2;

    /**
     * @return list<RuianRow>
     */
    public static function rows(VfrElement $record): array
    {
        return match ($record->name()) {
            'Obec' => [self::municipality($record)],
            'KatastralniUzemi' => [self::cadastralArea($record)],
            'CastObce' => [self::named(RuianTable::MunicipalityPart, $record)],
            'Ulice' => [self::named(RuianTable::Street, $record)],
            'Parcela' => self::parcel($record),
            'StavebniObjekt' => self::building($record),
            'AdresniMisto' => [self::addressPoint($record)],
            default => [],
        };
    }

    private static function municipality(VfrElement $record): RuianRow
    {
        return new RuianRow(RuianTable::Municipality, [
            $record->get('Kod')->text(),
            $record->get('Okres', 'Kod')->text(),
            $record->get('Nazev')->text(),
            Gml::point($record->get('Geometrie', 'DefinicniBod')),
            Gml::multiSurface($record->get('Geometrie', 'OriginalniHranice')),
        ]);
    }

    private static function cadastralArea(VfrElement $record): RuianRow
    {
        return new RuianRow(RuianTable::CadastralArea, [
            $record->get('Kod')->text(),
            $record->get('Obec', 'Kod')->text(),
            $record->get('Nazev')->text(),
            Gml::point($record->get('Geometrie', 'DefinicniBod')),
            Gml::multiSurface($record->get('Geometrie', 'OriginalniHranice')),
        ]);
    }

    private static function named(RuianTable $table, VfrElement $record): RuianRow
    {
        return new RuianRow($table, [
            $record->get('Kod')->text(),
            $record->get('Obec', 'Kod')->text(),
            $record->get('Nazev')->text(),
        ]);
    }

    /**
     * @return list<RuianRow> the parcel and its bonitované díly
     */
    private static function parcel(VfrElement $record): array
    {
        $id = $record->get('Id')->text();
        $area = (int) $record->get('VymeraParcely')->text();
        $protections = array_map(
            static fn(VfrElement $protection): string => $protection->get('Kod')->text(),
            $record->find('ZpusobyOchranyPozemku')?->children() ?? [],
        );

        return [
            new RuianRow(RuianTable::Parcel, [
                $id,
                $record->get('KatastralniUzemi', 'Kod')->text(),
                $record->get('DruhCislovaniKod')->text(),
                $record->get('KmenoveCislo')->text(),
                $record->find('PododdeleniCisla')?->text(),
                $area,
                $record->get('DruhPozemkuKod')->text(),
                $record->find('ZpusobyVyuzitiPozemku')?->text(),
                sprintf('{%s}', implode(',', $protections)),
                Gml::point($record->get('Geometrie', 'DefinicniBod')),
                Gml::polygon($record->get('Geometrie', 'OriginalniHranice')),
            ]),
            ...self::bpejParts($id, $area, $record->find('BonitovaneDily')?->children() ?? []),
        ];
    }

    /**
     * @param list<VfrElement> $parts
     * @return list<RuianRow>
     */
    private static function bpejParts(string $parcelId, int $parcelArea, array $parts): array
    {
        if ($parts === []) {
            return [];
        }

        $areas = array_map(static fn(VfrElement $part): int => (int) $part->get('Vymera')->text(), $parts);
        $gap = $parcelArea - array_sum($areas);
        $correction = abs($gap) <= self::MAX_ROUNDING_GAP ? $gap : 0;
        $largest = array_search(max($areas), $areas, strict: true);

        $rows = [];
        foreach ($parts as $index => $part) {
            $partCorrection = $index === $largest ? $correction : 0;
            $rows[] = new RuianRow(RuianTable::BpejPart, [
                $parcelId,
                $index + 1,
                $part->get('BonitovanaJednotkaKod')->text(),
                $areas[$index] + $partCorrection,
                $partCorrection,
            ]);
        }

        return $rows;
    }

    /**
     * @return list<RuianRow> none for a building without a house number, no address refers to it
     */
    private static function building(VfrElement $record): array
    {
        $part = $record->find('CastObce', 'Kod');
        if (!$part instanceof VfrElement) {
            return [];
        }

        return [
            new RuianRow(RuianTable::Building, [
                $record->get('Kod')->text(),
                $part->text(),
                $record->get('TypStavebnihoObjektuKod')->text(),
            ]),
        ];
    }

    private static function addressPoint(VfrElement $record): RuianRow
    {
        $point = $record->find('Geometrie', 'DefinicniBod', 'AdresniBod');

        return new RuianRow(RuianTable::AddressPoint, [
            $record->get('Kod')->text(),
            $record->get('StavebniObjekt', 'Kod')->text(),
            $record->find('Ulice', 'Kod')?->text(),
            $record->get('CisloDomovni')->text(),
            $record->find('CisloOrientacni')?->text(),
            $record->find('CisloOrientacniPismeno')?->text(),
            $record->get('Psc')->text(),
            $point instanceof VfrElement ? Gml::point($point) : null,
        ]);
    }
}
