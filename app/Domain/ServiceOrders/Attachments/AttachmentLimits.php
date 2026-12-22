<?php

namespace App\Domain\ServiceOrders\Attachments;

/** Limites das fotos da OS (T-09, SEC-014). Os limites de dimensao acompanham os CHECKs da tabela. */
final class AttachmentLimits
{
    public const MAX_PER_ORDER = 12;

    /** Fotos do aparelho recebido, na abertura da OS (D-98); contam no limite da ordem. */
    public const MAX_AT_INTAKE = 4;

    /** 25 MB (D-40): fotos de celular atuais (50 MP e 108 MP) passam de 10 MB. */
    public const MAX_BYTES = 26214400;

    /** Texto do limite para as mensagens da tela. */
    public const MAX_LABEL = '25 MB';

    /** Maior largura ou altura aceita no envio (igual ao CHECK do banco). */
    public const MAX_SIDE = 12000;

    /** Largura x altura maxima antes de decodificar: protege a memoria contra bomba de descompressao. */
    public const MAX_PIXELS = 110000000;   // ate 108 MP (D-40); a decodificacao de 108 MP usa cerca de 550 MB (ReprocessImage sobe o limite so nesse passo)

    /** Maior lado da foto guardada (reduz e economiza disco). */
    public const STORED_SIDE = 2048;

    public const JPEG_QUALITY = 85;

    public const LINK_MINUTES = 5;
}
