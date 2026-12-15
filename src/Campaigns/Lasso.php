<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

/**
 * A line drawn by hand around parcels on the map. It may cross itself, and its end is
 * joined with its beginning.
 */
final readonly class Lasso
{
    private const int MAX_POINTS = 5_000;

    /** Around Czechia, outside which S-JTSK is not defined: west, south, east, north. */
    private const array BOUNDS = [12.0, 48.5, 18.9, 51.1];

    /**
     * @param non-empty-list<array{float, float}> $points [longitude, latitude]
     */
    private function __construct(
        private array $points,
    ) {}

    /**
     * @param mixed $points at least three [longitude, latitude]
     */
    public static function read(mixed $points): ?self
    {
        if (!is_array($points) || count($points) < 3 || count($points) > self::MAX_POINTS) {
            return null;
        }

        $read = [];
        foreach ($points as $point) {
            $point = is_array($point) ? self::point($point[0] ?? null, $point[1] ?? null) : null;
            if ($point === null) {
                return null;
            }

            $read[] = $point;
        }

        return new self($read);
    }

    /**
     * @return array{float, float}|null
     */
    private static function point(mixed $longitude, mixed $latitude): ?array
    {
        if (!is_numeric($longitude) || !is_numeric($latitude)) {
            return null;
        }

        [$west, $south, $east, $north] = self::BOUNDS;
        $inside = $longitude >= $west && $longitude <= $east && $latitude >= $south && $latitude <= $north;

        return $inside ? [(float) $longitude, (float) $latitude] : null;
    }

    public function wellKnownText(): string
    {
        $pairs = array_map(static fn(array $point): string => sprintf('%.7F %.7F', $point[0], $point[1]), [
            ...$this->points,
            $this->points[0],
        ]);

        return sprintf('POLYGON((%s))', implode(', ', $pairs));
    }
}
