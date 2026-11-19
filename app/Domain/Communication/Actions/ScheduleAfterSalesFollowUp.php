<?php

namespace App\Domain\Communication\Actions;

use App\Domain\Communication\Models\CustomerFollowUp;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Carbon;

/**
 * Cria a tarefa de pos-venda na entrega (lote 4.1, OS-022): 7 dias depois da retirada, so para OS consertada
 * (sem conserto nao recebe: PROVAVEL, docs/database/02, a confirmar com o dono). Nasce pendente mesmo sem consentimento
 * ou com o recurso desligado: o envio (lote 4.4) revalida e cancela com o motivo. Uma tarefa por OS e tipo.
 */
class ScheduleAfterSalesFollowUp
{
    public const DAYS = 7;

    public function handle(ServiceOrder $os): ?CustomerFollowUp
    {
        if ($os->status !== ServiceOrderStatus::Delivered || $os->outcome !== ServiceOrderOutcome::Repaired || $os->delivered_at === null) {
            return null;
        }
        $existente = CustomerFollowUp::query()->where('service_order_id', $os->id)->where('kind', 'after_sales_7d')->first();
        if ($existente !== null) {
            return $existente;
        }
        $tarefa = (new CustomerFollowUp)->forceFill([
            'store_id' => $os->store_id,
            'customer_id' => $os->customer_id,
            'service_order_id' => $os->id,
            'kind' => 'after_sales_7d',
            'due_at' => Carbon::instance($os->delivered_at)->addDays(self::DAYS),
        ]);
        // A situacao inicial "pending" vem do DEFAULT do banco (aqui nao se escreve situacao de nada).
        $tarefa->save();

        return $tarefa->refresh();
    }
}
