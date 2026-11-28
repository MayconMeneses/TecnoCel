<?php

namespace App\Domain\Finance\Card;

use App\Support\Money\Money;

/**
 * Resultado da conta do cartao (D-67): total a digitar na maquininha, parcelas (a primeira leva os centavos que sobram),
 * acrescimo pago pelo cliente, taxa estimada da maquininha e o liquido da loja. Taxa e liquido so para o administrador.
 */
final readonly class InstallmentPlan
{
    public function __construct(
        public int $installments,
        public int $rateBasisPoints,
        public CardFeePayer $payer,
        public Money $price,
        public Money $total,
        public Money $firstInstallment,
        public Money $otherInstallment,
        public Money $surcharge,
        public Money $fee,
        public Money $net,
    ) {}

    /** "3x de R$ 35,12" ou, com centavos na primeira, "1x de R$ 35,14 + 2x de R$ 35,12". */
    public function label(): string
    {
        if ($this->installments === 1 || $this->firstInstallment->equals($this->otherInstallment)) {
            return $this->installments.'x de '.$this->otherInstallment->format();
        }

        return '1x de '.$this->firstInstallment->format().' + '.($this->installments - 1).'x de '.$this->otherInstallment->format();
    }
}
