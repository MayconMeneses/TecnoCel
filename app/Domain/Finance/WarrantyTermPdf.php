<?php

namespace App\Domain\Finance;

use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Settings\Models\StoreSettings;
use App\Domain\Settings\StoreLogo;
use App\Domain\Settings\StoreLogoWatermark;
use Carbon\CarbonImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * Termo de garantia da venda de aparelho celular (D-56), em PDF: pagina 1 com o comprovante da venda e pagina 2 com o
 * termo. Prazo pelo estado do aparelho (novo 1 ano, seminovo 6 meses, usado 3 meses), contado da data da compra. Nome e
 * dados da loja vem do cadastro da loja. O dompdf roda sem acesso a rede, sem PHP nem JavaScript no documento e lendo so
 * a pasta propria (chroot); todo texto do cadastro entra escapado pelo Blade. Com logotipo, ele tambem vai como marca
 * d'agua clara ocupando a folha, nas duas paginas.
 */
final class WarrantyTermPdf
{
    public const TIMEZONE = 'America/Fortaleza';

    public function render(StoreSale $venda): string
    {
        if ($venda->kind !== SaleKind::Device || $venda->device_condition === null) {
            throw new InvalidArgumentException('Termo de garantia so para venda de aparelho.');
        }
        $compra = CarbonImmutable::parse($venda->sold_at)->setTimezone(self::TIMEZONE);
        $html = view('pdf.termo-garantia', [
            'sale' => $venda,
            'store' => StoreSettings::query()->first(),
            'customer' => $venda->customer,
            'condition' => $venda->device_condition,
            'boughtAt' => $compra,
            'validUntil' => $compra->addMonthsNoOverflow($venda->device_condition->warrantyMonths()),
            'issuedAt' => CarbonImmutable::now(self::TIMEZONE),
            'logo' => StoreLogo::dataUri($venda->store_id),
            'watermark' => StoreLogoWatermark::for($venda->store_id),
        ])->render();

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

    public static function fileName(StoreSale $venda): string
    {
        return 'termo-garantia-'.CarbonImmutable::parse($venda->sold_at)->setTimezone(self::TIMEZONE)->format('Y-m-d').'-'.substr($venda->public_id, 0, 8).'.pdf';
    }
}
