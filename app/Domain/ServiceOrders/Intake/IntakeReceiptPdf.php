<?php

namespace App\Domain\ServiceOrders\Intake;

use App\Domain\ServiceOrders\Attachments\AttachmentCipher;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderSignature;
use App\Domain\Settings\Models\StoreSettings;
use App\Domain\Settings\StoreLogo;
use App\Domain\Settings\StoreLogoWatermark;
use App\Support\Pdf\SafePdf;
use Carbon\CarbonImmutable;

/**
 * Comprovante de entrada do aparelho (D-101), em PDF: loja, OS, cliente, aparelho, defeito, estado e acessorios como
 * foram registrados na abertura, com a assinatura colhida na tela ou a linha em branco para assinar no papel. Nunca traz
 * a senha do aparelho (so o indicador, D-06).
 */
final class IntakeReceiptPdf
{
    public const TIMEZONE = 'America/Fortaleza';

    public function render(ServiceOrder $os): string
    {
        return SafePdf::render($this->html($os));
    }

    public function html(ServiceOrder $os): string
    {
        $assinatura = ServiceOrderSignature::query()->where('service_order_id', $os->id)->first();
        $selada = $assinatura?->signature_sealed;

        return view('pdf.comprovante-entrada', [
            'order' => $os,
            'store' => StoreSettings::query()->first(),
            'customer' => $os->customer,
            'signature' => $assinatura,
            'signatureImage' => $selada === null ? null : 'data:image/png;base64,'.base64_encode(AttachmentCipher::open($selada)),
            'issuedAt' => CarbonImmutable::now(self::TIMEZONE),
            'timezone' => self::TIMEZONE,
            'logo' => StoreLogo::termDataUri($os->store_id),
            'watermark' => StoreLogoWatermark::for($os->store_id),
        ])->render();
    }

    public static function fileName(ServiceOrder $os): string
    {
        return 'comprovante-entrada-os-'.str_replace('/', '-', $os->protocol()).'.pdf';
    }
}
