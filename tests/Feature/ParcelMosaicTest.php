<?php

declare(strict_types=1);

use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Tests\Support\TestApp;

const MOSAIC = TestApp::MAP_DATA_DIRECTORY . '/mosaic.png';

const MOSAIC_FACTS = TestApp::MAP_DATA_DIRECTORY . '/mosaic.json';

/**
 * @return array{bounds: array{float, float, float, float}, parcels: int, municipalities: int,
 *     cadastralAreas: int, area: int, farmlandArea: int}
 */
function mosaic_facts(): array
{
    /** @var array{bounds: array{float, float, float, float}, parcels: int, municipalities: int,
     *     cadastralAreas: int, area: int, farmlandArea: int} */
    return json_decode((string) file_get_contents(MOSAIC_FACTS), associative: true, flags: JSON_THROW_ON_ERROR);
}

/**
 * The grey value of the mosaic at a place. Reads an 8 bit greyscale PNG without row filters,
 * as the specification describes it: https://www.w3.org/TR/png-3/
 */
function mosaic_at(float $longitude, float $latitude): int
{
    $png = (string) file_get_contents(MOSAIC);
    /** @var array{width: int, height: int, depth: int, colour: int} $header */
    $header = unpack('Nwidth/Nheight/Cdepth/Ccolour', $png, offset: 16);
    expect($header['depth'])->toBe(8)->and($header['colour'])->toBe(0);
    $data = '';
    for ($offset = 8; $offset < strlen($png); $offset += 12 + $length) {
        /** @var array{length: int, type: string} $chunk */
        $chunk = unpack('Nlength/a4type', $png, offset: $offset);
        $length = $chunk['length'];
        if ($chunk['type'] === 'IDAT') {
            $data .= substr($png, offset: $offset + 8, length: $length);
        }
    }
    $rows = (string) gzuncompress($data);

    [$west, $south, $east, $north] = mosaic_facts()['bounds'];
    $mercator = static fn(float $degrees): float => log(tan(M_PI_4 + (deg2rad($degrees) / 2)));
    $x = (int) ((($longitude - $west) / ($east - $west)) * $header['width']);
    $y = (int) (
        (($mercator($north) - $mercator($latitude)) / ($mercator($north) - $mercator($south))) * $header['height']
    );
    $row = $y * ($header['width'] + 1);
    expect(ord($rows[$row]))->toBe(0);

    return ord($rows[$row + 1 + $x]);
}

it('draws the mosaic of parcels for the landing page with every import', function (): void {
    TestApp::bootWithParcels();

    // Inside 1726/1, orná půda (2), and 1089/8, ovocný sad (6), both in KÚ Jičín.
    expect(mosaic_at(15.389101, 50.444003))->toBe(2)->and(mosaic_at(15.377557, 50.438387))->toBe(6);
    // Within the obec, but outside the excerpt of its parcels.
    expect(mosaic_at(15.34, 50.41))->toBe(0);
});

it('counts what the landing page says about the imported territory', function (): void {
    TestApp::bootWithParcels();

    $facts = mosaic_facts();

    expect($facts)
        ->toMatchArray(['parcels' => 289, 'municipalities' => 1, 'cadastralAreas' => 5])
        ->and($facts['farmlandArea'])
        ->toBeGreaterThan(36_467 + 17_468 + 13_166)
        ->and($facts['area'])
        ->toBeGreaterThan($facts['farmlandArea']);
});

it('draws the mosaic on request and needs imported data for it', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);
    $console = new ApplicationTester($app->console());
    $console->run(['command' => 'landing:mosaic']);
    expect($console->getStatusCode())->not->toBe(0)->and($console->getDisplay())->toContain('ruian:import');

    TestApp::importParcels($app);
    unlink(MOSAIC);
    TestApp::run($app, ['command' => 'landing:mosaic']);

    expect(MOSAIC)->toBeFile();
});
