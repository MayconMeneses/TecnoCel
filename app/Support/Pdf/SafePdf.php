<?php

namespace App\Support\Pdf;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

/**
 * PDF dos termos de garantia (venda D-56 e conserto D-66) com o dompdf fechado: sem acesso a rede, sem PHP nem
 * JavaScript no documento e lendo so a pasta propria (chroot). O HTML chega pronto do Blade, com o texto escapado.
 */
final class SafePdf
{
    public static function render(string $html): string
    {
        $pasta = storage_path('app/dompdf');
        File::ensureDirectoryExists($pasta);
        $opcoes = new Options;
        $opcoes->setIsRemoteEnabled(false);
        $opcoes->setIsPhpEnabled(false);
        $opcoes->setIsJavascriptEnabled(false);
        $opcoes->setChroot([$pasta]);
        $opcoes->setFontDir($pasta);
        $opcoes->setFontCache($pasta);
        $opcoes->setTempDir($pasta);
        $opcoes->setDefaultFont('DejaVu Sans');
        $pdf = new Dompdf($opcoes);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return (string) $pdf->output();
    }
}
