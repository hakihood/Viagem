<?php

declare(strict_types=1);

use Viagem\Tests\Support\FrozenClock;
use Viagem\Tests\Support\TestApp;

/*
 * Kampaň: parcels for one addressee, its message and what sending it does to the stav výkupu.
 */

it('keeps a kampaň with its totals and lists it newest first', function (): void {
    $clock = new FrozenClock('2026-12-15T09:30:00+01:00');
    $app = TestApp::bootWithParcels($clock, ['APP_DEMO' => '1']);
    TestApp::importParcels($app, TestApp::OTHER_MUNICIPALITY);
    $admin = demo_admin($app);
    $first = create_campaign($app, [BUILDING_PARCEL], $admin);
    $clock->set('2026-12-15T10:00:00+01:00');
    $second = create_campaign($app, [GARDEN_PARCEL, FIELD_PARCEL, ORCHARD_PARCEL], $admin);

    /** @var array{campaigns: list<array<string, mixed>>} $list */
    $list = json_body(admin_request($app, 'GET', '/api/admin/campaigns', session: $admin));
    expect($list['campaigns'])->toBe([
        [
            'id' => $second,
            'createdAt' => '2026-12-15T09:00:00+00:00',
            'count' => 3,
            'area' => 48_509,
            'cadastralAreas' => ['Jičín', 'Veliš u Jičína'],
        ],
        [
            'id' => $first,
            'createdAt' => '2026-12-15T08:30:00+00:00',
            'count' => 1,
            'area' => 1,
            'cadastralAreas' => ['Jičín'],
        ],
    ]);

    $response = admin_request($app, 'GET', '/api/admin/campaigns/' . $second, session: $admin);
    expect($response->getStatusCode())->toBe(200);
    expect(json_body($response))->toMatchArray([
        'id' => $second,
        'createdAt' => '2026-12-15T09:00:00+00:00',
        'count' => 3,
        // 11 417 + 36 467 + 625 m²
        'area' => 48_509,
        // 118 896,59 + 604 346,68 + 625 × 14,74 Kč
        'basePrice' => 732_455.77,
        'undetermined' => 0,
        'cancelled' => 0,
    ]);
});

it('writes one message with the parcels grouped by katastrální území and the date', function (): void {
    // Shortly after midnight in Prague, still the day before in UTC.
    $app = TestApp::bootWithParcels(new FrozenClock('2026-12-15T23:30:00+00:00'), ['APP_DEMO' => '1']);
    TestApp::importParcels($app, TestApp::OTHER_MUNICIPALITY);
    $admin = demo_admin($app);
    $id = create_campaign($app, [GARDEN_PARCEL, FIELD_PARCEL, BUILDING_PARCEL], $admin);

    /** @var array{message: string} $campaign */
    $campaign = json_body(admin_request($app, 'GET', '/api/admin/campaigns/' . $id, session: $admin));

    expect(str_replace("\u{A0}", ' ', $campaign['message']))->toBe(<<<'TEXT'
        16. 12. 2026

        Dobrý den,

        obracíme se na vás jako na majitele těchto parcel. Rádi bychom je od vás koupili. Jednat můžeme o celých parcelách i o spoluvlastnických podílech.

        Katastrální území Jičín
        st. 11/4, výměra 1 m²
        1726/1, výměra 36 467 m²

        Katastrální území Veliš u Jičína
        514, výměra 625 m²

        Celkem 3 parcely, 37 093 m².

        Pokud o prodeji uvažujete, ozvěte se nám prosím. Připravíme vám konkrétní nabídku.

        S pozdravem
        Viagem
        TEXT);
});

it('marks only parcels with no stav or zájem as osloveno when the message is copied', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    $admin = demo_admin($app);
    $stavy = [
        1_762_023_604 => null,
        2_526_534_604 => 'interest',
        2_526_536_604 => 'negotiating',
        2_526_537_604 => 'acquired',
        2_526_538_604 => 'rejected',
    ];
    foreach (array_filter($stavy) as $parcel => $status) {
        $path = sprintf('/api/admin/parcels/%d/acquisition', $parcel);
        admin_request($app, 'PUT', $path, ['status' => $status], $admin);
    }
    $id = create_campaign($app, array_keys($stavy), $admin);

    $response = admin_post($app, sprintf('/api/admin/campaigns/%d/contacted', $id), [], $admin);

    expect($response->getStatusCode())->toBe(200);
    expect(json_body($response))->toBe(['changed' => 2]);
    expect(array_map(
        static fn(int $parcel): ?string => acquisition_of($app, $parcel, $admin)['status'],
        array_keys($stavy),
    ))->toBe(['contacted', 'contacted', 'negotiating', 'acquired', 'rejected']);
    expect(array_column(acquisition_of($app, 2_526_534_604, $admin)['history'], 'status'))->toBe([
        'contacted',
        'interest',
    ]);

    // Copying again changes nothing, not even the history.
    expect(json_body(admin_post($app, sprintf('/api/admin/campaigns/%d/contacted', $id), [], $admin)))->toBe([
        'changed' => 0,
    ]);
    expect(acquisition_of($app, 2_526_534_604, $admin)['history'])->toHaveCount(2);
});

it('gives the message as a PDF and marks the parcels as osloveno', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    $admin = demo_admin($app);
    $id = create_campaign($app, [FIELD_PARCEL], $admin);

    $response = admin_post($app, sprintf('/api/admin/campaigns/%d/pdf', $id), [], $admin);

    expect($response->getStatusCode())->toBe(200);
    expect($response->getHeaderLine('Content-Type'))->toBe('application/pdf');
    expect($response->getHeaderLine('Content-Disposition'))->toContain(sprintf('kampan-%d.pdf', $id));
    $pdf = (string) $response->getBody();
    expect($pdf)->toStartWith('%PDF-')->and($pdf)->toContain('%%EOF');
    $text = pdf_text($pdf);
    expect($text)->toContain('Katastrální území Jičín')->and($text)->toContain('1726/1, výměra 36 467 m²');
    expect(acquisition_of($app, FIELD_PARCEL, $admin)['status'])->toBe('contacted');
});

it('keeps the font cache of the PDF out of vendor', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    $admin = demo_admin($app);
    $id = create_campaign($app, [FIELD_PARCEL], $admin);
    $fonts = dirname(__DIR__, 2) . '/vendor/setasign/tfpdf/font/unifont';
    $files = static function (string $pattern): array {
        $found = glob($pattern);

        return $found === false ? [] : $found;
    };
    $cacheFilesInVendor = static fn(): array => [
        ...$files($fonts . '/*.mtx.php'),
        ...$files($fonts . '/*.cw.dat'),
    ];
    foreach ($cacheFilesInVendor() as $file) {
        unlink($file);
    }

    admin_post($app, sprintf('/api/admin/campaigns/%d/pdf', $id), [], $admin);

    expect($cacheFilesInVendor())->toBe([]);
    expect(sys_get_temp_dir() . '/viagem-tfpdf/unifont/dejavusans.mtx.php')->toBeFile();
});

it('refuses a kampaň without known parcels and one that does not exist', function (): void {
    $app = TestApp::bootWithParcels(environment: ['APP_DEMO' => '1']);
    $admin = demo_admin($app);

    expect(admin_post($app, '/api/admin/campaigns', ['parcels' => []], $admin)->getStatusCode())->toBe(422);
    expect(admin_post($app, '/api/admin/campaigns', ['parcels' => [1]], $admin)->getStatusCode())->toBe(422);
    expect(admin_request($app, 'GET', '/api/admin/campaigns/9', session: $admin)->getStatusCode())->toBe(404);
    expect(admin_post($app, '/api/admin/campaigns/9/contacted', [], $admin)->getStatusCode())->toBe(404);
    expect(admin_post($app, '/api/admin/campaigns/9/pdf', [], $admin)->getStatusCode())->toBe(404);
    expect(admin_request($app, 'GET', '/api/admin/campaigns')->getStatusCode())->toBe(401);
    expect(admin_request($app, 'GET', '/api/admin/campaigns/1')->getStatusCode())->toBe(401);
});

/**
 * The text a PDF shows. tFPDF writes it as UTF-16 strings into compressed page streams.
 */
function pdf_text(string $pdf): string
{
    $text = '';
    preg_match_all('/stream\n(.*?)\nendstream/s', $pdf, $streams);
    foreach ($streams[1] as $stream) {
        $page = (string) gzuncompress($stream);
        preg_match_all('/\((.*?)(?<!\\\\)\) Tj/s', $page, $strings);
        foreach ($strings[1] as $string) {
            $text .= mb_convert_encoding(stripcslashes($string), 'UTF-8', 'UTF-16BE') . "\n";
        }
    }

    return str_replace("\u{A0}", ' ', $text);
}
