<?php

namespace App\Domain\Finance\Enums;

/** Lancamento do livro de pagamentos: o valor e sempre positivo e o tipo da o sentido (FINANCIAL_RULES secao 7). */
enum PaymentType: string
{
    case Payment = 'payment';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Payment => 'Pagamento',
            self::Refund => 'Estorno',
        };
    }
}
