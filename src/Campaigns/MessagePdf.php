<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use ReflectionClass;
use RuntimeException;
use tFPDF;

/**
 * Sets a message as a letter on A4. The font DejaVu, which comes with tFPDF, has all Czech
 * letters, and the file carries only those it uses.
 */
final class MessagePdf
{
    private const float LINE_HEIGHT = 6.0;

    public static function render(string $message): string
    {
        $cache = self::useWritableFontCache();
        // tFPDF writes its font cache without any locking, and a worker that includes a half
        // written file breaks its PDF. One render at a time is cheap for a letter.
        $lock = fopen($cache . '/lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new RuntimeException('Cannot lock the font cache ' . $cache);
        }

        try {
            return self::draw($message, $cache);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private static function draw(string $message, string $cache): string
    {
        // While it builds the font cache, tFPDF unlinks a width file that does not exist yet,
        // and the warning of that unlink fails a run that treats warnings as errors. The file is
        // deleted again by that same unlink.
        $fonts = $cache . '/unifont/dejavusans';
        if (!is_file($fonts . '.mtx.php')) {
            touch($fonts . '.cw127.php');
        }

        $pdf = new tFPDF();
        $pdf->SetTitle('Zpráva majiteli parcel', isUTF8: true);
        $pdf->SetCreator('Viagem', isUTF8: true);
        $pdf->SetMargins(left: 25, top: 25, right: 25);
        $pdf->SetAutoPageBreak(auto: true, margin: 25);
        $pdf->AddFont('DejaVu', '', 'DejaVuSans.ttf', uni: true);
        $pdf->SetFont('DejaVu', size: 10);
        $pdf->AddPage();
        // Line by line, because the library walks a text from its start for every character.
        foreach (explode("\n", $message) as $line) {
            if ($line === '') {
                $pdf->Ln(self::LINE_HEIGHT);

                continue;
            }

            $pdf->MultiCell(w: 0, h: self::LINE_HEIGHT, txt: $line, align: 'L');
        }

        /** @var string */
        return $pdf->Output(dest: 'S');
    }

    /**
     * tFPDF caches the metrics of a font next to the font and deletes old cache files there.
     * Vendor is no place to write to, so the cache goes to a directory of the system temp
     * directory, and the font files themselves stay in the package.
     */
    private static function useWritableFontCache(): string
    {
        $cache = sys_get_temp_dir() . '/viagem-tfpdf';
        if (defined('FPDF_FONTPATH')) {
            return $cache;
        }

        // Another worker may create the directory between the check and mkdir, which warns.
        // @mago-expect lint:no-error-control-operator
        if (
            !is_dir($cache . '/unifont')
            && !@mkdir($cache . '/unifont', 0o775, recursive: true)
            && !is_dir($cache . '/unifont')
        ) {
            throw new RuntimeException('Cannot create the font cache ' . $cache);
        }

        define('FPDF_FONTPATH', $cache);
        define(
            '_SYSTEM_TTFONTS',
            dirname((string) new ReflectionClass(tFPDF::class)->getFileName()) . '/font/unifont/',
        );

        return $cache;
    }
}
