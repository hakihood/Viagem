<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use RuntimeException;
use Viagem\Acquisition\AcquisitionStatus;
use Viagem\Parcels\ParcelList;
use Viagem\Parcels\ParcelLists;

/**
 * Parcels as files for other tools. Both formats name their columns the same.
 *
 * @phpstan-import-type SelectedParcel from ParcelList
 */
final readonly class ParcelExport
{
    private const array COLUMNS = [
        'id_ruian',
        'parcelni_cislo',
        'kmenove_cislo',
        'poddeleni',
        'katastralni_uzemi',
        'kod_katastralniho_uzemi',
        'obec',
        'vymera_m2',
        'druh_pozemku',
        'zakladni_cena_bpej_kc',
        'stav_vykupu',
    ];

    public function __construct(
        private ParcelLists $lists,
        private SelectedParcels $selected,
    ) {}

    /**
     * Semicolons and a byte order mark, as Excel with Czech settings expects them. The
     * number and the subdivision have columns of their own as well, because a spreadsheet
     * can take 11/4 for a date.
     *
     * @param list<int> $ids RÚIAN ids
     */
    public function csv(array $ids): string
    {
        $file = fopen('php://temp', 'w+b');
        if ($file === false) {
            throw new RuntimeException('No temporary file for the CSV export.');
        }

        fwrite($file, "\u{FEFF}");
        $rows = [
            self::COLUMNS,
            ...array_map(static fn(array $parcel): array => array_values(self::properties(
                $parcel,
            )), $this->lists->find($ids)->parcels),
        ];
        foreach ($rows as $row) {
            fputcsv($file, $row, separator: ';', escape: '', eol: "\r\n");
        }
        $csv = stream_get_contents($file, offset: 0);
        fclose($file);

        return $csv === false ? throw new RuntimeException('The CSV export could not be read back.') : $csv;
    }

    /**
     * A GeoJSON FeatureCollection per RFC 7946. The RÚIAN id is the feature id and a property.
     *
     * @param list<int> $ids RÚIAN ids
     */
    public function geoJson(array $ids): string
    {
        $geometries = $this->selected->geometries($ids);
        // The database writes the geometries as JSON already, so they go in as they are.
        $features = array_map(static fn(array $parcel): string => sprintf(
            '{"type":"Feature","id":%d,"geometry":%s,"properties":%s}',
            $parcel['id'],
            $geometries[$parcel['id']] ?? 'null',
            json_encode(
                self::properties($parcel),
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ),
        ), $this->lists->find($ids)->parcels);

        return sprintf('{"type":"FeatureCollection","features":[%s]}', implode(',', $features));
    }

    /**
     * @param SelectedParcel $parcel
     * @return array<string, int|string|null>
     */
    private static function properties(array $parcel): array
    {
        return array_combine(self::COLUMNS, [
            $parcel['id'],
            $parcel['label'],
            $parcel['number'],
            $parcel['subdivision'],
            $parcel['cadastralArea'],
            $parcel['cadastralAreaCode'],
            $parcel['municipality'],
            $parcel['area'],
            $parcel['landType'],
            $parcel['basePrice'] === null ? null : (int) round($parcel['basePrice']),
            AcquisitionStatus::tryFrom($parcel['status'] ?? '')?->label(),
        ]);
    }
}
