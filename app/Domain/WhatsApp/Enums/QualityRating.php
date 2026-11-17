<?php

namespace App\Domain\WhatsApp\Enums;

/** Classificacao de qualidade do numero na Meta. Vermelha pausa os envios automaticos (docs/WHATSAPP_INTEGRATION.md secao 8). */
enum QualityRating: string
{
    case Green = 'green';
    case Yellow = 'yellow';
    case Red = 'red';
    case Unknown = 'unknown';
}
