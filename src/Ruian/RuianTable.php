<?php

declare(strict_types=1);

namespace Viagem\Ruian;

/**
 * The tables a VFR record is written to, in the order their foreign keys need.
 */
enum RuianTable: string
{
    case Municipality = 'municipality';
    case CadastralArea = 'cadastral_area';
    case MunicipalityPart = 'municipality_part';
    case Street = 'street';
    case Parcel = 'parcel';
    case BpejPart = 'bpej_part';
    case Building = 'building';
    case AddressPoint = 'address_point';

    /**
     * @return non-empty-list<string> the columns of an imported row, the key first
     */
    public function columns(): array
    {
        return match ($this) {
            self::Municipality => ['code', 'district_code', 'name', 'definition_point', 'geom'],
            self::CadastralArea => ['code', 'municipality_code', 'name', 'definition_point', 'geom'],
            self::MunicipalityPart, self::Street => ['code', 'municipality_code', 'name'],
            self::Parcel => [
                'id',
                'cadastral_area_code',
                'numbering_type',
                'number',
                'subdivision',
                'area',
                'land_type',
                'land_use',
                'protections',
                'definition_point',
                'geom',
            ],
            self::BpejPart => ['parcel_id', 'position', 'bpej', 'area', 'rounding_correction'],
            self::Building => ['code', 'municipality_part_code', 'house_number_type'],
            self::AddressPoint => [
                'code',
                'building_code',
                'street_code',
                'house_number',
                'orientation_number',
                'orientation_letter',
                'postal_code',
                'geom',
            ],
        };
    }

    /**
     * @return string|null SQL condition for the rows that belong to the obec :municipality,
     *     null when the rows go away together with their parent
     */
    public function ownedByMunicipality(): ?string
    {
        return match ($this) {
            self::Municipality, self::BpejPart => null,
            self::CadastralArea, self::MunicipalityPart, self::Street => 'municipality_code = :municipality',
            self::Parcel => 'cadastral_area_code IN (
                SELECT code FROM cadastral_area WHERE municipality_code = :municipality)',
            self::Building
                => 'municipality_part_code IN (
                SELECT code FROM municipality_part WHERE municipality_code = :municipality)',
            self::AddressPoint => 'building_code IN (
                SELECT b.code FROM building b JOIN municipality_part p ON p.code = b.municipality_part_code
                WHERE p.municipality_code = :municipality)',
        };
    }
}
