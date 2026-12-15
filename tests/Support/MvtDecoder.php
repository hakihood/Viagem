<?php

declare(strict_types=1);

namespace Viagem\Tests\Support;

use UnexpectedValueException;

/**
 * Reads vector tiles independently of PostGIS, straight from the specification:
 * https://github.com/mapbox/vector-tile-spec/tree/master/2.1
 */
final class MvtDecoder
{
    /**
     * @return array<string, array<int, array<string, string|int>>> properties by layer name and feature id
     */
    public static function decode(string $tile): array
    {
        $layers = [];
        foreach (Protobuf::fields($tile) as [$field, $layer]) {
            if ($field !== 3 || !is_string($layer)) {
                throw new UnexpectedValueException('A tile holds only layers.');
            }
            [$name, $features] = self::layer($layer);
            $layers[$name] = $features;
        }

        return $layers;
    }

    /**
     * @return array{string, array<int, array<string, string|int>>}
     */
    private static function layer(string $bytes): array
    {
        $name = '';
        $version = 0;
        $keys = [];
        $values = [];
        $features = [];
        foreach (Protobuf::fields($bytes) as [$field, $value]) {
            match ($field) {
                1 => $name = (string) $value,
                2 => $features[] = Protobuf::fields((string) $value),
                3 => $keys[] = (string) $value,
                4 => $values[] = Protobuf::fields((string) $value)[0][1],
                5 => null, // extent
                15 => $version = $value,
                default => throw new UnexpectedValueException(sprintf('Unknown layer field %d.', $field)),
            };
        }
        if ($version !== 2) {
            throw new UnexpectedValueException('The tile does not follow version 2 of the specification.');
        }

        $decoded = [];
        foreach ($features as $fields) {
            $feature = array_column($fields, column_key: 1, index_key: 0);
            if ($feature[3] !== 3 || ($feature[4] ?? '') === '') {
                throw new UnexpectedValueException('Every feature must be a polygon with a geometry.');
            }
            $properties = [];
            foreach (array_chunk(Protobuf::varints((string) ($feature[2] ?? '')), length: 2) as [$key, $value]) {
                $properties[$keys[$key]] = $values[$value];
            }
            $decoded[(int) $feature[1]] = $properties;
        }

        return [$name, $decoded];
    }
}
