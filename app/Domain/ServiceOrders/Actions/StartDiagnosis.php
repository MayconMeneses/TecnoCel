<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Models\ServiceOrder;

/**
 * "Iniciar diagnostico" (recebido -> em_diagnostico). Permissao, tecnico atribuido, versao otimista e historico sao do
 * motor de transicoes (lote 2.2); esta Action so entrega o pedido a ele.
 */
class StartDiagnosis
{
    public function __construct(private readonly TransitionServiceOrder $motor) {}

    public function handle(User $ator, int $orderId, int $expectedVersion, ?string $requestKey = null): ServiceOrder
    {
        return $this->motor->handle($ator, $orderId, ServiceOrderTransition::StartDiagnosis, new TransitionRequest($expectedVersion, null, $requestKey));
    }
}
