<?php

declare(strict_types=1);

/*
 * Records the responses of the ČÚZK cadastre REST API that the tests replay. Each file keeps
 * the status line, the Content-Type and the body exactly as received, other headers are left
 * out. Needs a real API key and spends a few of its daily calls.
 *
 * The parcels are st. 11/4 in KÚ Jičín (RÚIAN id 1753233604), which Nahlížení do KN shows on
 * list vlastnictví 10001 (docs/research/overene-zdroje.md), and 1042/16 in KÚ Jičín (RÚIAN id
 * 1761072604), a pozemková parcela. Id 1 is no parcel.
 *
 * parcel-unauthorized.http was recorded on 2026-12-15 with a made up key, the API answers
 * every request without a valid key alike.
 *
 * Recorded on 2026-12-15. Parcel 99999 in KÚ Jičín does not exist.
 *
 * Usage, with the key in .env: docker compose run --rm tools php tests/Fixtures/cadastre/record.php [file ...]
 * Without file names it records all of them.
 */

const API = 'https://api-kn.cuzk.gov.cz/api/v1/';

const RECORDINGS = [
    'parcel-1753233604.http' => 'Parcely/1753233604',
    'parcel-search-1753233604.http' =>
        'Parcely/Vyhledani?KodKatastralnihoUzemi=659541&TypParcely=PKN'
            . '&DruhCislovaniParcely=1&KmenoveCisloParcely=11&PoddeleniCislaParcely=4',
    'parcel-1761072604.http' => 'Parcely/1761072604',
    'parcel-not-found.http' => 'Parcely/1',
    'parcel-search-none.http' =>
        'Parcely/Vyhledani?KodKatastralnihoUzemi=659541&TypParcely=PKN'
            . '&DruhCislovaniParcely=2&KmenoveCisloParcely=99999',
    'account.http' => 'AplikacniSluzby/StavUctu',
];

$key = getenv('CADASTRE_API_KEY');
if (!is_string($key) || $key === '') {
    fwrite(STDERR, "Set CADASTRE_API_KEY.\n");
    exit(1);
}

/** @var list<string> $argv */
$only = array_slice($argv, offset: 1);
foreach (RECORDINGS as $file => $path) {
    if ($only !== [] && !in_array($file, $only, strict: true)) {
        continue;
    }
    $request = curl_init(API . $path);
    if ($request === false) {
        throw new RuntimeException('Cannot start curl.');
    }
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['ApiKey: ' . $key, 'Accept: application/json'],
        CURLOPT_TIMEOUT => 30,
    ]);
    $body = curl_exec($request);
    if (!is_string($body)) {
        throw new RuntimeException(sprintf('%s failed: %s', $path, curl_error($request)));
    }
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    $type = curl_getinfo($request, CURLINFO_CONTENT_TYPE);
    file_put_contents(__DIR__ . '/' . $file, sprintf(
        "HTTP/2 %d \ncontent-type: %s\n\n%s",
        $status,
        is_string($type) ? $type : '',
        $body,
    ));
    echo sprintf("%s: %d\n", $file, $status);
}
