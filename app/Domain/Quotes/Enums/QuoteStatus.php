<?php

namespace App\Domain\Quotes\Enums;

/** Situacao da versao do orcamento (DB-009). Aprovada e recusada sao gravadas pelo lote 2.6; substituida, pela revisao. */
enum QuoteStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Approved = 'approved';
    case Refused = 'refused';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Sent => 'Enviado',
            self::Approved => 'Aprovado',
            self::Refused => 'Recusado',
            self::Superseded => 'Substituído',
        };
    }
}
