<?php

namespace App\Domain\ServiceOrders\Labels;

use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Pdf\SafePdf;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

/**
 * Etiqueta do aparelho (D-104): numero da OS, aparelho e um QR Code com o endereco da ordem. Nao traz dado do cliente, e
 * o endereco so abre para quem esta logado nesta loja. O QR e desenhado no servidor, sem servico de fora.
 */
final class OrderLabelPdf
{
    private const PT_PER_MM = 72 / 25.4;

    public function render(ServiceOrder $os, LabelSize $tamanho): string
    {
        return SafePdf::render($this->html($os, $tamanho), [0, 0, $tamanho->width() * self::PT_PER_MM, $tamanho->height() * self::PT_PER_MM]);
    }

    public function html(ServiceOrder $os, LabelSize $tamanho): string
    {
        return view('pdf.etiqueta-ordem', [
            'protocol' => $os->protocol(),
            'device' => mb_strimwidth(trim($os->device_brand.' '.$os->device_model), 0, 34, '...'),
            'size' => $tamanho,
            'qr' => 'data:image/png;base64,'.base64_encode((new Writer(new GDLibRenderer(600, 2)))->writeString(self::address($os))),
        ])->render();
    }

    public static function address(ServiceOrder $os): string
    {
        return route('ordens.show', ['order' => $os->public_id]);
    }

    public static function fileName(ServiceOrder $os): string
    {
        return 'etiqueta-os-'.str_replace('/', '-', $os->protocol()).'.pdf';
    }
}
