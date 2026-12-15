<?php

declare(strict_types=1);

namespace Viagem\Tests\Support;

use UnexpectedValueException;

/**
 * One feature of a vector tile layer, see MvtDecoder.
 */
final class MvtFeature
{
    /**
     * @param list<array{int, string|int|float}> $fields
     * @param list<string> $keys
     * @param list<string|int|float> $values
     * @return array{id: int|null, type: string, properties: array<string, string|int|float>}
     */
    public static function decode(array $fields, array $keys, array $values): array
    {
        $feature = array_column($fields, column_key: 1, index_key: 0);
        $type = match ($feature[3] ?? 0) {
            1 => 'Point',
            3 => 'Polygon',
            default => throw new UnexpectedValueException('Every feature must be a point or a polygon.'),
        };
        if (($feature[4] ?? '') === '') {
            throw new UnexpectedValueException('Every feature must have a geometry.');
        }
        $properties = [];
        foreach (array_chunk(Protobuf::varints((string) ($feature[2] ?? '')), length: 2) as [$key, $value]) {
            $properties[$keys[$key]] = $values[$value];
        }

        return ['id' => isset($feature[1]) ? (int) $feature[1] : null, 'type' => $type, 'properties' => $properties];
    }
}
