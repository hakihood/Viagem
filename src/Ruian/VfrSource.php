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

        return $this->open(
            $name,
            $use,
            missing: static fn(): never => throw new RuntimeException(sprintf('%s does not exist.', $name)),
        );
    }

    /**
     * Hands a local copy of the change file of the whole country for one day to $use.
     *
     * @template T
     * @param callable(VfrFile): T $use
     * @return T|null null when there is no file for the day, which ČÚZK does on days without
     *     changes (FAQ VFR, question 17), and for today until the file is out after midnight
     */
    public function changes(DateTimeImmutable $day, callable $use): mixed
    {
        return $this->open(self::changeFileName($day), $use, missing: static fn(): null => null);
    }

    public static function changeFileName(DateTimeImmutable $day): string
    {
        return sprintf('%s_ST_ZKSH.xml.zip', $day->format('Ymd'));
    }

    /**
     * @template T
     * @template M
     * @param callable(VfrFile): T $use
     * @param callable(): M $missing called when the server or the directory has no such file
     * @return T|M
     */
    private function open(string $name, callable $use, callable $missing): mixed
    {
        if (is_dir($this->location)) {
            $path = $this->location . '/' . $name;

            return is_file($path) ? $use(new VfrFile($path)) : $missing();
        }

        $directory = sprintf('%s/vfr-%s', sys_get_temp_dir(), bin2hex(random_bytes(8)));
        mkdir($directory);
        $path = $directory . '/' . $name;
        try {
            return self::download($this->location . '/' . $name, $path) ? $use(new VfrFile($path)) : $missing();
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
            rmdir($directory);
        }
    }

    /**
     * @return bool false when the server answers 404 Not Found
     */
    private static function download(string $url, string $path): bool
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
            if (curl_getinfo($request, CURLINFO_RESPONSE_CODE) === 404) {
                return false;
            }

            throw new RuntimeException(sprintf('Cannot download %s: %s', $url, curl_error($request)));
        }

        return true;
    }
}
