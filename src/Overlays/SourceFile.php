<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use RuntimeException;

/**
 * Where the files of an overlay come from: a server, or a directory with the same files.
 */
final readonly class SourceFile
{
    /**
     * @param string $location base URL or directory
     */
    public function __construct(
        private string $location,
    ) {}

    /**
     * Hands a local copy of the file to $use and cleans it up afterwards.
     *
     * @template T
     * @param callable(string): T $use called with the path of the file
     * @return T
     */
    public function open(string $name, callable $use): mixed
    {
        if (is_dir($this->location)) {
            $path = $this->location . '/' . $name;
            if (!is_file($path)) {
                throw new RuntimeException(sprintf('%s does not exist.', $path));
            }

            return $use($path);
        }

        $path = self::temporaryPath();
        try {
            self::download($this->location . '/' . $name, $path);

            return $use($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public static function temporaryPath(): string
    {
        return sprintf('%s/overlay-%s', sys_get_temp_dir(), bin2hex(random_bytes(8)));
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
            CURLOPT_TIMEOUT => 1_800,
        ]);
        $done = curl_exec($request);
        fclose($file);
        if ($done === false) {
            throw new RuntimeException(sprintf('Cannot download %s: %s', $url, curl_error($request)));
        }
    }
}
