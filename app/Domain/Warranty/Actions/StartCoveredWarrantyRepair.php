<?php

namespace App\Domain\Warranty\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\TransitionServiceOrder;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Models\ServiceOrder;

/**
 * "Garantia coberta: iniciar conserto" (transicao 15, em_diagnostico -> em_conserto, pula orcamento e aprovacao).
 * Permissao, tecnico atribuido, cobertura coberta, versao e historico sao do motor.
 */
class StartCoveredWarrantyRepair
{
    public function __construct(private readonly TransitionServiceOrder $motor) {}

    public function handle(User $ator, int $orderId, int $expectedVersion, ?string $requestKey = null): ServiceOrder
    {
        return $this->motor->handle($ator, $orderId, ServiceOrderTransition::WarrantyCoveredStartRepair, new TransitionRequest($expectedVersion, null, $requestKey));
    }
}
