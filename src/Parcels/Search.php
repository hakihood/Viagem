<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use PDO;

/**
 * Suggestions for the search field: obce, parcels by parcelní číslo within a katastrální
 * území (for example "Jičín st. 11/4") and addresses. Case and diacritics do not matter,
 * and every result is also a suggestion for a query that is still being typed.
 *
 * @phpstan-type Result array{type: string, label: string, context: string, parcelId: int|null, bounds: list<float>}
 */
final readonly class Search
{
    private const int LIMIT = 10;

    /** Optional katastrální území, optional "st." and the number, which fits an integer, with its optional subdivision. */
    private const string PARCEL_NUMBER = '~^(?:(?<area>.*?)\s+)?(?<building>st\.?\s*)?(?<number>\d{1,9})(?<slash>/(?<subdivision>\d*))?$~u';

    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @return list<Result> obce first, then parcels, then addresses
     */
    public function suggest(string $query): array
    {
        $folded = $this->fold($query);
        if ($folded === '') {
            return [];
        }

        $results = [...$this->municipalities($folded), ...$this->parcels($folded), ...$this->addresses($folded)];

        return array_slice($results, offset: 0, length: self::LIMIT);
    }

    private function fold(string $query): string
    {
        $statement = $this->pdo->prepare("SELECT fold(regexp_replace(trim(:query), '\\s+', ' ', 'g'))");
        $statement->execute(['query' => $query]);

        return (string) $statement->fetchColumn();
    }

    /**
     * @return list<Result>
     */
    private function municipalities(string $folded): array
    {
        return $this->results("SELECT 'municipality' AS type, name AS label, 'obec' AS context, NULL AS parcel_id, geom
            FROM municipality
            WHERE fold(name) LIKE :prefix OR fold(name) LIKE '% ' || :prefix
            ORDER BY fold(name) LIKE :prefix DESC, name
            LIMIT 5", ['prefix' => $this->escapeLike($folded) . '%']);
    }

    /**
     * @return list<Result>
     */
    private function parcels(string $folded): array
    {
        if (preg_match(self::PARCEL_NUMBER, $folded, $match) !== 1) {
            return [];
        }

        $hasSlash = ($match['slash'] ?? '') !== '';

        return $this->results("SELECT 'parcel' AS type, p.label, 'k. ú. ' || ca.name AS context, p.id AS parcel_id, p.geom
            FROM parcel p
            JOIN cadastral_area ca ON ca.code = p.cadastral_area_code
            WHERE fold(ca.name) LIKE :area
                AND (NOT :building::boolean OR p.numbering_type = 1)
                AND CASE WHEN :has_slash::boolean
                    THEN p.number = :number::integer AND p.subdivision::text LIKE :subdivision
                    ELSE p.number::text LIKE :number::text || '%'
                END
            ORDER BY
                ca.name,
                p.number::text = :number::text DESC,
                p.numbering_type DESC,
                p.number,
                p.subdivision NULLS FIRST
            LIMIT 8", [
            'area' => $this->escapeLike($match['area']) . '%',
            'building' => $match['building'] !== '' ? 'true' : 'false',
            'has_slash' => $hasSlash ? 'true' : 'false',
            'number' => $match['number'],
            'subdivision' => ($match['subdivision'] ?? '') . '%',
        ]);
    }

    /**
     * Every word of the query must appear in the address or the name of its obec. A number that is the house
     * number exactly comes before numbers that only contain it.
     *
     * @return list<Result>
     */
    private function addresses(string $folded): array
    {
        $words = array_values(array_filter(
            explode(separator: ' ', string: str_replace(',', ' ', $folded)),
            static fn(string $word): bool => $word !== '',
        ));
        $numbers = array_values(array_filter($words, ctype_digit(...)));

        return $this->results("WITH address AS (
                SELECT
                    a.code,
                    a.house_number,
                    coalesce(s.name, mp.name) || ' '
                        || CASE b.house_number_type WHEN 2 THEN 'č. ev. ' ELSE '' END
                        || a.house_number
                        || coalesce('/' || a.orientation_number || coalesce(a.orientation_letter, ''), '') AS label,
                    m.name AS municipality,
                    a.geom
                FROM address_point a
                JOIN building b ON b.code = a.building_code
                JOIN municipality_part mp ON mp.code = b.municipality_part_code
                JOIN municipality m ON m.code = mp.municipality_code
                LEFT JOIN street s ON s.code = a.street_code
                -- A few disputed addresses have no point, so there is nothing to show
                WHERE a.geom IS NOT NULL
            ),
            -- The parcel of an address is slow to find, so only for those that are shown
            shown AS (
                SELECT *, house_number::text = ANY (:numbers::text[]) AS exact
                FROM address
                WHERE fold(label || ' ' || municipality) LIKE ALL (:patterns::text[])
                ORDER BY exact DESC, label
                LIMIT 8
            )
            SELECT 'address' AS type, label, municipality AS context, parcel.id AS parcel_id, shown.geom
            FROM shown
            LEFT JOIN LATERAL (
                SELECT id FROM parcel
                WHERE ST_Intersects(parcel.geom_3857, ST_Transform(shown.geom, 3857))
                LIMIT 1
            ) parcel ON true
            ORDER BY exact DESC, label", [
            'patterns' => $this->textArray(array_map(
                fn(string $word): string => '%' . $this->escapeLike($word) . '%',
                $words,
            )),
            'numbers' => $this->textArray($numbers),
        ]);
    }

    /**
     * @param array<string, string> $parameters
     * @return list<Result>
     */
    private function results(string $sql, array $parameters): array
    {
        $statement = $this->pdo->prepare("
            SELECT coalesce(json_agg(json_build_object(
                'type', type,
                'label', label,
                'context', context,
                'parcelId', parcel_id,
                'bounds', json_build_array(ST_XMin(e), ST_YMin(e), ST_XMax(e), ST_YMax(e))
            )), '[]')
            FROM ({$sql}) AS result, box2d(ST_Transform(geom, 4326)) AS e
        ");
        $statement->execute($parameters);

        /** @var list<Result> $results */
        $results = json_decode((string) $statement->fetchColumn(), associative: true, flags: JSON_THROW_ON_ERROR);

        return $results;
    }

    private function escapeLike(string $text): string
    {
        return addcslashes($text, characters: '\\%_');
    }

    /**
     * @param list<string> $values
     */
    private function textArray(array $values): string
    {
        return (
            '{'
            . implode(',', array_map(
                static fn(string $value): string => '"' . addcslashes($value, characters: '\\"') . '"',
                $values,
            ))
            . '}'
        );
    }
}
