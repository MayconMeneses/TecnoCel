<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Credit\Actions\MarkServiceOrderCredit;
use App\Domain\Finance\Actions\RecordPayment;
use App\Domain\Finance\OrderBalanceCalculator;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Data\DeliveryPayment;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Facades\DB;

/**
 * Receber e entregar no mesmo quadro (D-105): pagamento, entrega e fiado em uma transacao so. Se a entrega falhar (OS
 * mudada por outra pessoa, sem permissao), o pagamento tambem nao fica gravado. As regras continuam nas Actions de cada
 * parte; repetir com as mesmas chaves devolve o que ja foi gravado.
 */
final class ReceiveAndDeliver
{
    public function __construct(
        private readonly RecordPayment $receber,
        private readonly DeliverServiceOrder $entregar,
        private readonly MarkServiceOrderCredit $fiado,
    ) {}

    /** @param  ?string  $creditDueOn  nulo: sem fiado; texto (pode ser vazio): data combinada do saldo que faltar */
    public function handle(User $ator, int $orderId, string $deliveredToName, int $expectedVersion, string $requestKey, ?DeliveryPayment $pagamento, ?string $creditDueOn): ServiceOrder
    {
        return DB::transaction(function () use ($ator, $orderId, $deliveredToName, $expectedVersion, $requestKey, $pagamento, $creditDueOn): ServiceOrder {
            if ($pagamento !== null) {
                $this->receber->handle($ator, $orderId, $pagamento->method, $pagamento->amount, $pagamento->idempotencyKey, $pagamento->choice);
            }
            $os = $this->entregar->handle($ator, $orderId, $deliveredToName, $expectedVersion, $requestKey);
            if ($creditDueOn !== null && OrderBalanceCalculator::for($os)->receivable?->isPositive()) {
                $this->fiado->handle($ator, $os->id, $creditDueOn);
            }

            return $os;
        });
    }
}
