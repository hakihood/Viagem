<?php

declare(strict_types=1);

/*
 * Cuts the committed LPIS excerpt out of the real export of okres Jičín. The export is a
 * zip with one zip per katastrální území. The excerpt keeps the zips of the katastrální
 * území in tests/Fixtures/ruian byte for byte and leaves out all others.
 *
 * Source: https://mze.gov.cz/public/app/eagriapp/lpisdata/<name of the excerpt>
 * Usage:  php make-excerpt.php <downloaded zip> <excerpt zip>
 */

const CADASTRAL_AREAS = [
    // obec Jičín
    659_541, // Jičín
    725_838, // Popovice u Jičína
    740_217, // Moravčice
    740_225, // Robousy
    771_775, // Hubálov
    // obec Veliš
    778_133, // Veliš u Jičína
    778_141, // Vesec u Jičína
    // obec Libuň, only the katastrální území with the parcels of the change file
    683_523, // Libuň
];

/** @var list<string> $argv */
[, $source, $target] = $argv;

$export = new ZipArchive();
$export->open($source, ZipArchive::RDONLY);
$excerpt = new ZipArchive();
$excerpt->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$kept = 0;
for ($index = 0; $index < $export->numFiles; $index++) {
    $name = (string) $export->getNameIndex($index);
    if (preg_match('~^\d{8}-CZ\d{4}-(\d{6})-DPB-SHP-A\.zip$~', $name, $match) !== 1) {
        continue;
    }
    if (!in_array((int) $match[1], CADASTRAL_AREAS, strict: true)) {
        continue;
    }

    $excerpt->addFromString($name, (string) $export->getFromIndex($index));
    // The entries are zips already, so they are stored as they are.
    $excerpt->setCompressionName($name, ZipArchive::CM_STORE);
    // A fixed time keeps the archive identical between runs.
    $excerpt->setMtimeName($name, 1_796_083_200);
    $kept++;
}
$excerpt->close();

printf("%d katastrální území\n", $kept);
