<?php

namespace App\Domain\ServiceOrders\Attachments;

/** Limites das fotos da OS (T-09, SEC-014). Os limites de dimensao acompanham os CHECKs da tabela. */
final class AttachmentLimits
{
    public const MAX_PER_ORDER = 12;

    public const MAX_BYTES = 10485760;

    /** Maior largura ou altura aceita no envio (igual ao CHECK do banco). */
    public const MAX_SIDE = 12000;

    /** Largura x altura maxima antes de decodificar: protege a memoria contra bomba de descompressao. */
    public const MAX_PIXELS = 36000000;

    /** Maior lado da foto guardada (reduz e economiza disco). */
    public const STORED_SIDE = 2048;

    public const JPEG_QUALITY = 85;

    public const LINK_MINUTES = 5;
}
