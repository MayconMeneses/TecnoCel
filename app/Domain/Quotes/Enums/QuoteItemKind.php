<?php

namespace App\Domain\Quotes\Enums;

/** Tipo da linha do orcamento: servico ou peca. */
enum QuoteItemKind: string
{
    case Service = 'service';
    case Part = 'part';

    public function label(): string
    {
        return match ($this) {
            self::Service => 'Serviço',
            self::Part => 'Peça',
        };
    }
}
