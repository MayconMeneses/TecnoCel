<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\AvailableTransitions;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Delivery\ChargedBaseAmount;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Facades\DB;

/**
 * Registrar entrega (lote 2.8, OS-006, D-17): quem retirou vem da tela; funcionario, data e hora vem da sessao e do
 * relogio do servidor; o valor cobrado base e calculado aqui (nunca vem do navegador) com a OS travada. Entrega com
 * saldo pendente e permitida. delivered_at e a "entrega efetiva" de onde a garantia (Fase 5) conta o prazo.
 */
class DeliverServiceOrder
{
    public function __construct(private readonly TransitionServiceOrder $motor) {}

    public function handle(User $ator, int $orderId, string $deliveredToName, int $expectedVersion, ?string $requestKey = null): ServiceOrder
    {
        return DB::transaction(function () use ($ator, $orderId, $deliveredToName, $expectedVersion, $requestKey): ServiceOrder {
            // Trava antes de calcular: o desfecho e a versao aprovada lidos aqui sao os que o motor vai gravar.
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            // So calcula quando a entrega e possivel para este ator: senao o motor responde com 403 ou estado invalido.
            $possivel = AvailableTransitions::among($ator, $os, [ServiceOrderTransition::RegisterDelivery]) !== [];
            $valor = $possivel ? ChargedBaseAmount::for($os) : null;

            return $this->motor->handle($ator, $orderId, ServiceOrderTransition::RegisterDelivery, new TransitionRequest($expectedVersion, null, $requestKey, $deliveredToName, $valor));
        });
    }
}
