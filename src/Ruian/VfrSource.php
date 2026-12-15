<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use DateTimeImmutable;
use RuntimeException;

/**
 * Where the VFR files come from: the ČÚZK server, or a directory with the same files.
 */
final readonly class VfrSource
{
    public const string CUZK = 'https://vdp.cuzk.gov.cz/vymenny_format/soucasna';

    /**
     * @param string $location base URL or directory
     */
    public function __construct(
        private string $location,
    ) {}

    /**
     * Hands a local copy of the obec's monthly file to $use and cleans it up afterwards.
     *
     * @template T
     * @param DateTimeImmutable $date the last day of a month, the only days ČÚZK publishes
     * @param callable(VfrFile): T $use
     * @return T
     */
    public function municipality(int $code, DateTimeImmutable $date, callable $use): mixed
    {
        $name = sprintf('%s_OB_%d_UKSH.xml.zip', $date->format('Ymd'), $code);
        if (is_dir($this->location)) {
            return $use(new VfrFile($this->location . '/' . $name));
        }

        $directory = sprintf('%s/vfr-%s', sys_get_temp_dir(), bin2hex(random_bytes(8)));
        mkdir($directory);
        $path = $directory . '/' . $name;
        try {
            self::download($this->location . '/' . $name, $path);

            return $use(new VfrFile($path));
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
            rmdir($directory);
        }
    }

    private static function download(string $url, string $path): void
    {
        $file = fopen($path, mode: 'wb');
        $request = curl_init($url);
        if ($file === false || $request === false) {
            throw new RuntimeException(sprintf('Cannot start the download of %s.', $url));
        }

        curl_setopt_array($request, [
            CURLOPT_FILE => $file,
            CURLOPT_FAILONERROR => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 600,
        ]);
        $done = curl_exec($request);
        fclose($file);
        if ($done === false) {
            throw new RuntimeException(sprintf('Cannot download %s: %s', $url, curl_error($request)));
        }
    }
}
