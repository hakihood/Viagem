<?php

declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use Symfony\Component\Console\Tester\ApplicationTester;
use Viagem\Tests\Support\TestApp;
use Viagem\Tests\Support\TestDatabase;

it('imports the parcels, addresses and boundaries of an obec from its RÚIAN file', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);

    $output = TestApp::importParcels($app);

    // Counted in the fixture file with grep, not with our reader.
    expect($output)->toContain('Jičín: 289 parcels, 76 addresses, 5 cadastral areas, data as of 2026-11-30');
});

it('imports every obec of okres Jičín when no obec is named', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);

    $output = TestApp::run($app, ['command' => 'ruian:import', '--date' => '2026-11-30']);

    // The fixture list of the okres holds the four obce with a fixture file.
    expect($output)->toContain('Okres 3604: 4 obce')->toContain('Jičín: 289 parcels')->toContain('Veliš: ');
});

it('imports the obce of the okres it is given', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);

    $output = TestApp::run($app, ['command' => 'ruian:import', '--district' => '3604', '--date' => '2026-11-30']);

    expect($output)->toContain('Jičín: 289 parcels')->toContain('Veliš: ');
});

it('fails with a clear message for an okres without obce', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);

    $console = new ApplicationTester($app->console());
    $console->run(['command' => 'ruian:import', '--district' => '1', '--date' => '2026-11-30']);

    expect($console->getStatusCode())->not->toBe(0)->and($console->getDisplay())->toContain('Okres 1');
});

it('gives a rounding gap of the bonitované díly to the largest one and records it', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);

    $output = TestApp::importParcels($app);

    // The parcels and their areas were found in the fixture file with grep.
    expect($output)
        ->toContain('rounding gap closed on 3 parcels')
        ->and(bpej_parts(1_761_089_604)) // 1089/8, 13 166 m²
        ->toBe([['32001', 121, 0], ['32051', 13_045, 1]])
        ->and(bpej_parts(1_762_045_604)) // 1726/1, 36 467 m²
        ->toBe([['30900', 2_738, 0], ['31010', 33_497, 1], ['36401', 232, 0]]);
});

it('keeps a larger gap, where part of the parcel has no BPEJ', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);

    TestApp::importParcels($app, TestApp::OTHER_MUNICIPALITY);

    // 337/7 in Veliš u Jičína has 467 m², only 457 m² of them with a BPEJ.
    expect(bpej_parts(1_924_036_604))->toBe([['31100', 457, 0]]);
});

/**
 * Reads what later modules read: the stored bonitované díly have no HTTP endpoint yet.
 *
 * @return list<array{string, int, int}> BPEJ, area and rounding correction
 */
function bpej_parts(int $parcel): array
{
    $statement = TestDatabase::connect()->prepare(
        'SELECT bpej, area, rounding_correction FROM bpej_part WHERE parcel_id = :parcel ORDER BY position',
    );
    $statement->execute(['parcel' => $parcel]);

    /** @var list<array{string, int, int}> */
    return $statement->fetchAll(PDO::FETCH_NUM);
}

it('records how fresh the imported data are', function (): void {
    $app = TestApp::bootWithParcels();

    $response = $app->handle(new ServerRequest('GET', '/api/datasets'));

    expect($response->getStatusCode())
        ->toBe(200)
        // The import also cuts the basemap when the stored one does not fit, which records its date.
        ->and(json_body($response))
        ->toMatchArray(['ruian' => ['date' => '2026-11-30']]);
});

it('fails with a clear message when the file of the obec does not exist', function (): void {
    $app = TestApp::boot();
    TestApp::run($app, ['command' => 'migrate']);

    $console = new ApplicationTester($app->console());
    $console->run(['command' => 'ruian:import', '--municipality' => ['1'], '--date' => '2026-11-30']);

    expect($console->getStatusCode())
        ->not
        ->toBe(0)
        // The console breaks long messages into lines.
        ->and(preg_replace('/\s+/', replacement: '', subject: $console->getDisplay()))
        ->toContain('20261130_OB_1_UKSH.xml.zipdoesnotexist');
});
