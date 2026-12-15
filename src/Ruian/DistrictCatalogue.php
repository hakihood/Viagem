<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use RuntimeException;

/**
 * Resolves an okres to its obce with the list that the public RÚIAN portal VDP of ČÚZK
 * exports. The katastrální území of each obec come with the obec's own RÚIAN file.
 */
final readonly class DistrictCatalogue
{
    public const string VDP = 'https://vdp.cuzk.gov.cz/vdp/ruian/obce?kodOk=%d&search=&mediaType=csv';

    /** Okres Jičín. */
    public const int DEFAULT_DISTRICT = 3604;

    /** The CSV starts with a byte order mark and this header. */
    private const string HEADER = "\u{FEFF}Kód;Název Obce;";

    /**
     * @param string $location the URL of the VDP export with %d for the okres code, or a
     *     directory with the exports saved as obce-<okres code>.csv
     */
    public function __construct(
        private string $location,
    ) {}

    /**
     * @return non-empty-list<int> RÚIAN codes of the obce in the okres
     * @throws RuntimeException when ČÚZK lists no obce for the code
     */
    public function municipalities(int $district): array
    {
        $csv = $this->download($district);
        if (!str_starts_with($csv, self::HEADER)) {
            throw new RuntimeException(sprintf('Okres %d: ČÚZK does not list any obce for this code.', $district));
        }

        $codes = [];
        foreach (array_slice(explode("\n", trim(str_replace("\r", replace: '', subject: $csv))), offset: 1) as $line) {
            $codes[] = (int) explode(';', $line, limit: 2)[0];
        }
        if ($codes === []) {
            throw new RuntimeException(sprintf('Okres %d: ČÚZK does not list any obce for this code.', $district));
        }

        return $codes;
    }

    private function download(int $district): string
    {
        if (is_dir($this->location)) {
            $path = sprintf('%s/obce-%d.csv', $this->location, $district);

            return is_file($path) ? (string) file_get_contents($path) : '';
        }

        $url = sprintf($this->location, $district);
        $request = curl_init($url);
        if ($request === false) {
            throw new RuntimeException(sprintf('Cannot start the download of %s.', $url));
        }
        curl_setopt_array($request, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FAILONERROR => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 60,
        ]);
        $csv = curl_exec($request);
        if (!is_string($csv)) {
            throw new RuntimeException(sprintf('Cannot download %s: %s', $url, curl_error($request)));
        }

        return $csv;
    }
}
