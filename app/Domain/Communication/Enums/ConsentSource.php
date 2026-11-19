<?php

namespace App\Domain\Communication\Enums;

/** De onde veio o registro: balcao, formulario assinado, mensagem do cliente (opt-out pelo WhatsApp) ou sistema. */
enum ConsentSource: string
{
    case Counter = 'counter';
    case SignedForm = 'signed_form';
    case CustomerMessage = 'customer_message';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Counter => 'Balcão',
            self::SignedForm => 'Formulário assinado',
            self::CustomerMessage => 'Mensagem do cliente no WhatsApp',
            self::System => 'Sistema',
        };
    }
}
