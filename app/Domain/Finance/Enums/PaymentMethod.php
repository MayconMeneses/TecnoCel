<?php

namespace App\Domain\Finance\Enums;

/** Metodos de pagamento da v1 (D-21, FIN-D14): sem parcelamento, maquininha, taxa ou conciliacao. */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Pix = 'pix';
    case DebitCard = 'debit_card';
    case CreditCard = 'credit_card';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Dinheiro',
            self::Pix => 'Pix',
            self::DebitCard => 'Cartão de débito',
            self::CreditCard => 'Cartão de crédito',
        };
    }
}
