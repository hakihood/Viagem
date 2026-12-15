<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

/**
 * The plomby of a parcel: the řízení in which it is affected by a change of rights, as
 * rizeniPlomby lists them (schema RizeniDef).
 *
 * @phpstan-import-type Plomb from CadastreLookup
 */
final class Plombs
{
    /**
     * @return list<Plomb>
     */
    public static function fromApi(mixed $proceedings): array
    {
        return array_map(self::plomb(...), array_values(array_filter(ApiValue::list($proceedings), is_array(...))));
    }

    /**
     * @param array<mixed> $proceeding
     * @return Plomb
     */
    private static function plomb(array $proceeding): array
    {
        return [
            'type' => ApiValue::text($proceeding['typRizeni'] ?? null) ?? '',
            'number' => ApiValue::integer($proceeding['poradoveCislo'] ?? null) ?? 0,
            'year' => ApiValue::integer($proceeding['rok'] ?? null) ?? 0,
            'office' => ApiValue::integer($proceeding['kodPracoviste'] ?? null) ?? 0,
        ];
    }
}
