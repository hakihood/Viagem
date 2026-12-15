<?php

declare(strict_types=1);

/*
 * Cuts the committed excerpt out of a real daily RÚIAN change file of the whole Czech
 * Republic. Every element is copied byte for byte, only whole elements are left out:
 *
 * - the header is kept, with PredchoziSoubor that chains the files
 * - parcels are kept when their definition point lies in one of the circles below, the
 *   same as in make-excerpt.php, when they lie in a katastrální území named below, or
 *   when their id is named below
 * - all zaniklé prvky are kept, they hold only a type, an id and a transaction
 * - all other collections (okresy, obce, streets, buildings, addresses...) are left out
 *
 * Source: https://vdp.cuzk.gov.cz/vymenny_format/soucasna/<name of the excerpt>
 * Usage:  php make-change-excerpt.php <downloaded zip> <excerpt zip>
 */

const CIRCLES = [
    // S-JTSK x, y, radius in metres, as in make-excerpt.php
    [-677_457.0, -1_022_327.0, 60.0], // Pševes, 26 is split into 26/1 and 26/2 on 2026-12-01
    [-681_450.0, -1_022_185.0, 40.0], // Kopidlno, 910/1 gives 47 m² to the new 910/4 on 2026-12-01
    [-674_725.0, -1_006_625.0, 50.0], // Libuň, 170/1 gives most of its area to the new 170/3 and 170/4
];

const CADASTRAL_AREAS = [
    667_081, // Kbelnice, in okres Jičín but not in the fixtures, so the sync must leave it out
];

const PARCELS = [
    104_723_093_010, // 49/6 in KÚ 619116, far from okres Jičín, has no boundary in the file
];

/** @var list<string> $argv */
[, $source, $target] = $argv;
$entry = basename($source, suffix: '.zip');
$xml = (string) file_get_contents(sprintf('zip://%s#%s', $source, $entry));

/** The first value of an element such as "pai:Id" in a record. */
$value = static function (string $record, string $element): string {
    preg_match(sprintf('~<%1$s>([^<]*)</%1$s>~', $element), $record, $match);

    return $match[1] ?? '';
};

$kept = 0;
$xml = (string) preg_replace_callback(
    '~<vf:Parcela .*?</vf:Parcela>~s',
    static function (array $match) use ($value, &$kept): string {
        $parcel = $match[0];
        [$x, $y] = array_map(floatval(...), explode(' ', $value($parcel, element: 'gml:pos')));
        $keep =
            array_any(CIRCLES, static fn(array $circle): bool => hypot($x - $circle[0], $y - $circle[1]) < $circle[2])
            || in_array((int) $value($parcel, element: 'kui:Kod'), CADASTRAL_AREAS, strict: true)
            || in_array((int) $value($parcel, element: 'pai:Id'), PARCELS, strict: true);
        $kept += $keep ? 1 : 0;

        return $keep ? $parcel : '';
    },
    $xml,
);
// Data keeps only the collections of parcels and of zaniklé prvky, in their order.
$collections = '';
foreach (['Parcely', 'ZaniklePrvky'] as $collection) {
    if (preg_match(sprintf('~<vf:%1$s>.*?</vf:%1$s>~s', $collection), $xml, $match) === 1) {
        $collections .= $match[0];
    }
}
$xml = (string) preg_replace_callback(
    '~<vf:Data>.*</vf:Data>~s',
    static fn(): string => '<vf:Data>' . $collections . '</vf:Data>',
    $xml,
);

$zip = new ZipArchive();
$zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString($entry, $xml);
$zip->setCompressionName($entry, ZipArchive::CM_DEFLATE, 9);
// A fixed time keeps the archive identical between runs.
$zip->setMtimeName($entry, 1_796_083_200);
$zip->close();

printf("%d parcels\n", $kept);
