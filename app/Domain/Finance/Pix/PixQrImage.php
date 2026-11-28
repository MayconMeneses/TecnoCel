<?php

namespace App\Domain\Finance\Pix;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Imagem do QR Code do Pix (D-67): SVG desenhado no servidor pela bacon/bacon-qr-code (BSD-2, a mesma do login em duas
 * etapas) e entregue como data URI, que a CSP aceita em img-src. Nada sai do servidor nem passa por servico de fora.
 */
final class PixQrImage
{
    public static function dataUri(string $copiaECola, int $lado = 280): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle($lado, 2), new SvgImageBackEnd)))->writeString($copiaECola);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
