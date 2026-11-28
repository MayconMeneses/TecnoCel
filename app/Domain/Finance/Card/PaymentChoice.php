<?php

namespace App\Domain\Finance\Card;

/** O que a tela escolheu no pagamento (D-67): so escolhas, nunca valores calculados. Validado por PaymentDetails. */
final readonly class PaymentChoice
{
    public function __construct(
        public string $machine = '',
        public int $installments = 1,
        public string $payer = 'customer',
        public string $tendered = '',
    ) {}
}
