<?php

declare(strict_types=1);

/*
 * Cuts the committed Q100 excerpt out of the real national file of HEIS VÚV. Only whole
 * rings are left out, every kept value is copied byte for byte:
 *
 * - a ring is kept when its bounding box meets the box below, around fixture parcels of Jičín
 * - so are the rings inside the bounding box of a kept ring, the holes in it
 * - a polygon is kept with its attributes when at least one of its rings is kept
 * - the bounding boxes and value ranges in the headers are computed again from the kept points
 *
 * The metadata file is kept for the date of the data, the PDF catalogue is left out.
 *
 * Source: https://heis.vuv.cz/data/webmap/datovesady/isvs/ZaplavUzemi/E_ISVS$ZAPL_UZ100.zip
 * Usage:  php make-excerpt.php <downloaded zip> <excerpt zip>
 */

// S-JTSK x min, y min, x max, y max around the two circles in the centre of Jičín in
// tests/Fixtures/ruian/make-excerpt.php. The other fixture parcels lie outside the zones.
const BOX = [-672_300.0, -1_013_400.0, -671_900.0, -1_012_150.0];

const BASE = 'D03_ZaplUzemi100Vody';

/**
 * @param resource $stream
 */
function read_exactly($stream, int $length): string
{
    $bytes = '';
    while (strlen($bytes) < $length && !feof($stream)) {
        $bytes .= (string) fread($stream, max(1, $length - strlen($bytes)));
    }

    return $bytes;
}

/**
 * @return list<int|float>
 */
function values(string $format, string $bytes, int $offset = 0): array
{
    /** @var list<int|float> */
    return array_values((array) unpack($format, $bytes, $offset));
}

function integer(string $format, string $bytes, int $offset = 0): int
{
    return (int) values($format, $bytes, $offset)[0];
}

/**
 * @param list<float> $values
 * @return array{float, float}
 */
function range_of(array $values): array
{
    return [min([INF, ...$values]), max([-INF, ...$values])];
}

/**
 * @param array{float, float, float, float} $a
 * @param array{float, float, float, float} $b
 */
function meets(array $a, array $b): bool
{
    return $a[0] <= $b[2] && $a[2] >= $b[0] && $a[1] <= $b[3] && $a[3] >= $b[1];
}

/**
 * @param array{float, float, float, float} $inner
 * @param array{float, float, float, float} $outer
 */
function inside(array $inner, array $outer): bool
{
    return $inner[0] >= $outer[0] && $inner[2] <= $outer[2] && $inner[1] >= $outer[1] && $inner[3] <= $outer[3];
}

/**
 * @param list<array{float, float, float, float}> $boxes
 * @return array{float, float, float, float}
 */
function union(array $boxes): array
{
    [$xMin] = range_of(array_column($boxes, 0));
    [$yMin] = range_of(array_column($boxes, 1));
    [, $xMax] = range_of(array_column($boxes, 2));
    [, $yMax] = range_of(array_column($boxes, 3));

    return [$xMin, $yMin, $xMax, $yMax];
}

/**
 * Keeps the rings of one PolygonZ (or PolygonZM) record that meet BOX, with their holes.
 *
 * @return array{content: string, box: array{float, float, float, float}, z: array{float, float}}|null
 */
function cut(string $content): ?array
{
    $parts = integer('V', $content, offset: 36);
    $points = integer('V', $content, offset: 40);
    $starts = [...values(sprintf('V%d', $parts), $content, offset: 44), $points];
    $xy = 44 + (4 * $parts);
    $z = $xy + (16 * $points) + 16;
    $hasM = strlen($content) > ($z + (8 * $points));
    $m = $z + (8 * $points) + 16;

    $rings = [];
    for ($part = 0; $part < $parts; $part++) {
        $first = (int) $starts[$part];
        $count = (int) $starts[$part + 1] - $first;
        $coordinates = values(sprintf('e%d', 2 * $count), $content, $xy + (16 * $first));
        $xs = array_map(
            floatval(...),
            array_filter($coordinates, static fn(int $i): bool => ($i % 2) === 0, ARRAY_FILTER_USE_KEY),
        );
        $ys = array_map(
            floatval(...),
            array_filter($coordinates, static fn(int $i): bool => ($i % 2) === 1, ARRAY_FILTER_USE_KEY),
        );
        [$xMin, $xMax] = range_of(array_values($xs));
        [$yMin, $yMax] = range_of(array_values($ys));
        $rings[] = ['first' => $first, 'count' => $count, 'box' => [$xMin, $yMin, $xMax, $yMax]];
    }
    $outer = array_filter($rings, static fn(array $ring): bool => meets($ring['box'], BOX));
    $kept = array_values(array_filter($rings, static fn(
        array $ring,
    ): bool => array_any($outer, static fn(array $o): bool => inside($ring['box'], $o['box']))));
    if ($kept === []) {
        return null;
    }

    $partBytes = '';
    $xyBytes = '';
    $zBytes = '';
    $mBytes = '';
    $total = 0;
    foreach ($kept as $ring) {
        $partBytes .= pack('V', $total);
        $total += $ring['count'];
        $xyBytes .= substr($content, $xy + (16 * $ring['first']), 16 * $ring['count']);
        $zBytes .= substr($content, $z + (8 * $ring['first']), 8 * $ring['count']);
        $mBytes .= $hasM ? substr($content, $m + (8 * $ring['first']), 8 * $ring['count']) : '';
    }
    $box = union(array_column($kept, 'box'));
    $zRange = range_of(array_map(floatval(...), values(sprintf('e%d', $total), $zBytes)));
    $record =
        substr($content, offset: 0, length: 4)
        . pack('e4', ...$box)
        . pack('V2', count($kept), $total)
        . $partBytes
        . $xyBytes
        . pack('e2', ...$zRange)
        . $zBytes;
    if ($hasM) {
        $record .= pack('e2', ...range_of(array_map(floatval(...), values(sprintf('e%d', $total), $mBytes)))) . $mBytes;
    }

    return ['content' => $record, 'box' => $box, 'z' => $zRange];
}

/** @var list<string> $argv */
[, $source, $target] = $argv;

$input = new ZipArchive();
$input->open($source, ZipArchive::RDONLY);
$shp = $input->getStream(BASE . '.shp');
$dbf = (string) $input->getFromName(BASE . '.dbf');
if ($shp === false) {
    exit("No shapefile in the archive.\n");
}

$header = read_exactly($shp, length: 100);
$records = [];
$kept = [];
for ($index = 0; ($recordHeader = read_exactly($shp, length: 8)) !== ''; $index++) {
    $content = read_exactly($shp, 2 * integer('N', $recordHeader, offset: 4));
    /** @var array{float, float, float, float} $box */
    $box = array_map(floatval(...), values('e4', $content, offset: 4));
    $record = meets($box, BOX) ? cut($content) : null;
    if ($record !== null) {
        $records[] = $record;
        $kept[] = $index;
    }
}

// The shapefile, its index and the attribute rows of the kept polygons.
$shpBody = '';
$shxBody = '';
$offset = 50;
foreach ($records as $number => $record) {
    $words = intdiv(strlen($record['content']), 2);
    $shxBody .= pack('N2', $offset, $words);
    $shpBody .= pack('N2', $number + 1, $words) . $record['content'];
    $offset += 4 + $words;
}
$box = union(array_column($records, 'box'));
$zRange = range_of([...array_column(array_column($records, 'z'), 0), ...array_column(array_column($records, 'z'), 1)]);
$fileHeader = static fn(int $bytes): string => (
    substr($header, offset: 0, length: 24)
    . pack('N', intdiv($bytes, 2))
    . substr($header, offset: 28, length: 8)
    . pack('e6', ...$box, ...$zRange)
    . substr($header, offset: 84, length: 16)
);

$headerLength = integer('v', $dbf, offset: 8);
$rowLength = integer('v', $dbf, offset: 10);
$dbfBody =
    substr($dbf, offset: 0, length: 4) . pack('V', count($kept)) . substr($dbf, offset: 8, length: $headerLength - 8);
foreach ($kept as $row) {
    $dbfBody .= substr($dbf, $headerLength + ($row * $rowLength), $rowLength);
}

$output = new ZipArchive();
$output->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$files = [
    BASE . '.shp' => $fileHeader(100 + strlen($shpBody)) . $shpBody,
    BASE . '.shx' => $fileHeader(100 + strlen($shxBody)) . $shxBody,
    BASE . '.dbf' => $dbfBody . "\x1A",
    BASE . '.prj' => (string) $input->getFromName(BASE . '.prj'),
    BASE . '.cpg' => (string) $input->getFromName(BASE . '.cpg'),
    'MD_ISVS$ZaplavUzemi.xml' => (string) $input->getFromName('MD_ISVS$ZaplavUzemi.xml'),
];
foreach ($files as $name => $bytes) {
    $output->addFromString($name, $bytes);
    $output->setCompressionName($name, ZipArchive::CM_DEFLATE, 9);
    // A fixed time keeps the archive identical between runs.
    $output->setMtimeName($name, 1_796_083_200);
}
$output->close();

printf("%d polygons kept\n", count($records));
