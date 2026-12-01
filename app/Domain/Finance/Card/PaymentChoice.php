<?php

namespace App\Domain\Finance\Card;

/**
 * O que a tela escolheu no pagamento (D-67): so escolhas, nunca valores calculados. Validado por PaymentDetails.
 * D-72: credit liga o fiado; paidNow e o valor pago agora (vazio = zero) e dueOn a data combinada (AAAA-MM-DD, opcional).
 */
final readonly class PaymentChoice
{
    public function __construct(
        public string $machine = '',
        public int $installments = 1,
        public string $payer = 'customer',
        public string $tendered = '',
        public bool $credit = false,
        public string $paidNow = '',
        public string $dueOn = '',
    ) {}
}
