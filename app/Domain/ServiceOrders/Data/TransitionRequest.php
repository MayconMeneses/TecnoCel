<?php

namespace App\Domain\ServiceOrders\Data;

use App\Support\Money\Money;

/**
 * Dados que a tela ou a Action entrega ao motor. expectedVersion e a versao que a tela mostrou (concorrencia
 * otimista, 409 se mudou); requestKey torna o duplo clique idempotente. Os campos de entrega so valem em registrar_entrega.
 */
final readonly class TransitionRequest
{
    public function __construct(
        public int $expectedVersion,
        public ?string $reason = null,
        public ?string $requestKey = null,
        public ?string $deliveredToName = null,
        public ?Money $chargedBaseAmount = null,
    ) {}
}
