<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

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
}
