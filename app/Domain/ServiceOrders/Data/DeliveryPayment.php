<?php

namespace App\Domain\ServiceOrders\Data;

use App\Domain\Finance\Card\PaymentChoice;

/** Pagamento recebido junto com a entrega (D-105), como foi digitado; RecordPayment valida e calcula no servidor. */
final readonly class DeliveryPayment
{
    public function __construct(
        public string $method,
        public string $amount,
        public string $idempotencyKey,
        public PaymentChoice $choice = new PaymentChoice,
    ) {}
}
