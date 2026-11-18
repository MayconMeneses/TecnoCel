<?php

namespace App\Domain\Quotes\Enums;

/** Canal em que o cliente aprovou o orcamento (D-05); o funcionario registra, o cliente nao aprova sozinho. */
enum QuoteDecisionChannel: string
{
    case InPerson = 'in_person';
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::InPerson => 'Presencial',
            self::Phone => 'Telefone',
            self::WhatsApp => 'WhatsApp',
        };
    }
}
