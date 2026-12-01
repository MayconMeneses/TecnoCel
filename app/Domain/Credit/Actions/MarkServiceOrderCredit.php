<?php

namespace App\Domain\Credit\Actions;

use App\Domain\Credit\CreditSplit;
use App\Domain\Finance\OrderBalanceCalculator;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fiado da OS (D-72): o saldo da OS entregue ja e o "a receber" (D-17); aqui so fica registrada a escolha de fiado e a
 * data combinada, sem copiar o valor. O pagamento continua pelo pagamento da OS. Uma marca por OS; repetir nao duplica.
 */
final class MarkServiceOrderCredit
{
    public function handle(User $ator, int $orderId, string $dueOn): void
    {
        if (! $ator->hasPermission(Permission::PaymentRecord)) {
            throw new AuthorizationException;
        }
        $data = CreditSplit::dueDate($dueOn);
        DB::transaction(function () use ($ator, $orderId, $data): void {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            $saldo = OrderBalanceCalculator::for($os)->receivable;
            if ($os->status !== ServiceOrderStatus::Delivered || $saldo === null || ! $saldo->isPositive()) {
                throw ValidationException::withMessages(['credit' => 'Só fica fiado a ordem entregue com saldo a receber.']);
            }
            DB::table('service_order_credit_terms')->insertOrIgnore([
                'store_id' => $os->store_id, 'service_order_id' => $os->id, 'due_on' => $data?->format('Y-m-d'),
                'created_by_user_id' => $ator->id, 'created_at' => Carbon::now(),
            ]);
        });
    }
}
