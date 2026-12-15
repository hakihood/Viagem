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
     * @return array<string, array<int, array<string, string|int|float>>> properties by layer name and feature id
     */
    public static function decode(string $tile): array
    {
        return array_map(static fn(array $features): array => array_column(
            $features,
            column_key: 'properties',
            index_key: 'id',
        ), self::features($tile));
    }

    /**
     * Like decode(), but keeps every feature with its geometry type, so a layer may hold a
     * polygon and a point with the same id.
     *
     * @return array<string, list<array{id: int, type: string, properties: array<string, string|int|float>}>>
     */
    public static function features(string $tile): array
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
     * @return array{string, list<array{id: int, type: string, properties: array<string, string|int|float>}>}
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

        $decoded = array_map(static fn(array $fields): array => MvtFeature::decode($fields, $keys, $values), $features);

        return [$name, $decoded];
    }
}
