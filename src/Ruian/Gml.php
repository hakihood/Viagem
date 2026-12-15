<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use UnexpectedValueException;

/**
 * Turns the GML geometry of VFR into EWKT. Arcs stay arcs (CIRCULARSTRING), PostGIS
 * replaces them by lines during the import.
 */
final class Gml
{
    private const string SRID = 'SRID=5514;';

    /**
     * @param VfrElement $container the element around the gml:Point or gml:MultiPoint
     */
    public static function point(VfrElement $container): string
    {
        $point = $container->find('Point') ?? $container->get('MultiPoint', 'pointMembers', 'Point');

        return sprintf('%sPOINT(%s)', self::SRID, $point->get('pos')->text());
    }

    /**
     * @param VfrElement $container the element around the gml:Polygon
     */
    public static function polygon(VfrElement $container): string
    {
        return self::SRID . self::polygonText($container->get('Polygon'));
    }

    /**
     * @param VfrElement $container the element around the gml:MultiSurface
     */
    public static function multiSurface(VfrElement $container): string
    {
        $polygons = array_map(static fn(VfrElement $member): string => self::polygonText($member->get(
            'Polygon',
        )), $container->get('MultiSurface')->children());

        return sprintf('%sMULTISURFACE(%s)', self::SRID, implode(',', $polygons));
    }

    private static function polygonText(VfrElement $polygon): string
    {
        $rings = array_map(static fn(VfrElement $boundary): string => self::ring(
            $boundary->children()[0],
        ), $polygon->children());

        return sprintf('CURVEPOLYGON(%s)', implode(',', $rings));
    }

    private static function ring(VfrElement $ring): string
    {
        if ($ring->name() === 'LinearRing') {
            return self::coordinates($ring->get('posList'));
        }

        // A gml:Ring is a chain of lines and arcs. A circle is always the whole ring.
        $segments = [];
        foreach ($ring->children() as $member) {
            $line = $member->find('LineString');
            if ($line !== null) {
                $segments[] = self::coordinates($line->get('posList'));
                continue;
            }

            $segment = $member->get('Curve', 'segments')->children()[0];
            $segments[] = match ($segment->name()) {
                'ArcString' => 'CIRCULARSTRING' . self::coordinates($segment->get('posList')),
                'Circle' => self::circle($segment->get('posList')),
                default => throw new UnexpectedValueException(sprintf('Unknown GML segment %s.', $segment->name())),
            };
        }

        return count($segments) === 1 ? $segments[0] : sprintf('COMPOUNDCURVE(%s)', implode(',', $segments));
    }

    /**
     * "x y x y" to "(x y,x y)".
     */
    private static function coordinates(VfrElement $posList): string
    {
        return '(' . preg_replace('/(\S+ \S+) /', replacement: '$1,', subject: $posList->text()) . ')';
    }

    /**
     * GML gives a circle by any three of its points, PostGIS wants a point, the opposite
     * one and the first again. Starting in the west makes the circle and the hole around
     * it, which list different points, come out the same.
     */
    private static function circle(VfrElement $posList): string
    {
        [$ax, $ay, $bx, $by, $cx, $cy] = array_map(floatval(...), explode(' ', $posList->text()));
        // Relative to the first point, so the squares keep their precision.
        [$bx, $by, $cx, $cy] = [$bx - $ax, $by - $ay, $cx - $ax, $cy - $ay];
        $double = 2 * (($bx * $cy) - ($by * $cx));
        $b = $bx ** 2 + $by ** 2;
        $c = $cx ** 2 + $cy ** 2;
        $x = (($cy * $b) - ($by * $c)) / $double;
        $y = (($bx * $c) - ($cx * $b)) / $double;
        $radius = hypot($x, $y);

        return sprintf(
            'CIRCULARSTRING(%1$.3F %3$.3F,%2$.3F %3$.3F,%1$.3F %3$.3F)',
            $ax + $x - $radius,
            $ax + $x + $radius,
            $ay + $y,
        );
    }
}
