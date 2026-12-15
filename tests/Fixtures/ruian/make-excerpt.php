<?php

declare(strict_types=1);

/*
 * Cuts the committed RÚIAN excerpt out of a real VFR file of one obec. Every element is
 * copied byte for byte, only whole elements are left out:
 *
 * - the header, the obec and all its katastrální území are kept
 * - parcels are kept when their definition point lies in one of the circles below
 * - buildings are kept when they stand on a kept parcel, addresses when they belong to a
 *   kept building, streets and parts of the obec when a kept address uses them
 *
 * Source: https://vdp.cuzk.gov.cz/vymenny_format/soucasna/<name of the excerpt>
 * Usage:  php make-excerpt.php <downloaded zip> <excerpt zip>
 */

const CIRCLES = [
    // S-JTSK x, y, radius in metres
    'OB_572659' => [
        [-672_059.0, -1_013_201.0, 150.0], // the centre of Jičín with st. 11/4 and arcs in the boundaries
        [-670_105.0, -1_013_175.0, 200.0], // gardens and orchards around 1089/8, whose BPEJ parts miss 1 m²
        [-669_241.0, -1_012_606.0, 300.0], // fields and forest around 1726/1 and 1726/12, which miss 1 m² too
        [-672_106.0, -1_012_236.0, 60.0], // a round parcel and the hole around it
    ],
    'OB_573728' => [
        [-675_096.0, -1_015_852.0, 80.0], // Veliš, 68/2 and 337/7 have no BPEJ on 343 m² and 10 m² of their area
    ],
    'OB_573060' => [
        [-677_457.0, -1_022_327.0, 60.0], // Pševes, 26 that the change file of 2026-12-01 splits into 26/1 and 26/2
        [-681_450.0, -1_022_185.0, 40.0], // Kopidlno, 910/1 that gives 47 m² to the new 910/4 on the same day
    ],
    'OB_573124' => [
        [-674_725.0, -1_006_625.0, 50.0], // Libuň, 170/1 under a díl of LPIS, split on 2026-12-01
    ],
];

/** @var list<string> $argv */
[, $source, $target] = $argv;
$entry = basename($source, suffix: '.zip');
$xml = (string) file_get_contents(sprintf('zip://%s#%s', $source, $entry));
$circles = CIRCLES[substr($entry, offset: 9, length: 9)];

/**
 * @param string $element local name of the records to filter
 * @param Closure(string): bool $keep
 */
$filter = static function (string $element, Closure $keep) use (&$xml): void {
    $xml = (string) preg_replace_callback(
        sprintf('~<vf:%1$s .*?</vf:%1$s>~s', $element),
        static fn(array $match): string => $keep($match[0]) === true ? $match[0] : '',
        $xml,
    );
};
/** The first value of an element such as "pai:Id" in a record. */
$value = static function (string $record, string $element): string {
    preg_match(sprintf('~<%1$s>([^<]*)</%1$s>~', $element), $record, $match);

    return $match[1] ?? '';
};

$parcels = [];
$buildings = [];
$parts = [];
$streets = [];

$filter('Parcela', keep: static function (string $parcel) use ($value, $circles, &$parcels): bool {
    [$x, $y] = array_map(floatval(...), explode(' ', $value($parcel, element: 'gml:pos')));
    $kept = array_any($circles, static fn(array $circle): bool => hypot($x - $circle[0], $y - $circle[1]) < $circle[2]);
    if ($kept) {
        $parcels[] = $value($parcel, element: 'pai:Id');
    }

    return $kept;
});
$filter('StavebniObjekt', keep: static function (string $building) use ($value, &$parcels, &$buildings, &$parts): bool {
    $kept = in_array($value($building, element: 'pai:Id'), $parcels, strict: true);
    if ($kept) {
        $buildings[] = $value($building, element: 'soi:Kod');
        $parts[] = $value($building, element: 'coi:Kod');
    }

    return $kept;
});
$filter('AdresniMisto', keep: static function (string $address) use ($value, &$buildings, &$streets): bool {
    $kept = in_array($value($address, element: 'soi:Kod'), $buildings, strict: true);
    if ($kept) {
        $streets[] = $value($address, element: 'uli:Kod');
    }

    return $kept;
});
$filter('Ulice', keep: static fn(string $street): bool => in_array(
    $value($street, element: 'uli:Kod'),
    $streets,
    strict: true,
));
$filter('CastObce', keep: static fn(string $part): bool => in_array(
    $value($part, element: 'coi:Kod'),
    $parts,
    strict: true,
));
$filter('Zsj', keep: static fn(): bool => false);

$zip = new ZipArchive();
$zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString($entry, $xml);
$zip->setCompressionName($entry, ZipArchive::CM_DEFLATE, 9);
// A fixed time keeps the archive identical between runs.
$zip->setMtimeName($entry, 1_796_083_200);
$zip->close();

printf("%d parcels, %d buildings\n", count($parcels), count($buildings));
