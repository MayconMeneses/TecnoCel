<?php

namespace App\Domain\ServiceOrders\Payments;

use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ponto de verificacao do T-08: cancelar so sem pagamento confirmado. A tabela payments chega na Fase 3; enquanto nao
 * existir, nao ha pagamento. Quando existir, vale o saldo liquido (pagamentos menos estornos) maior que zero.
 * O motor resolve esta classe pelo container, entao um teste ou a Fase 3 pode trocar a implementacao.
 */
class ConfirmedPaymentCheck
{
    public function exists(ServiceOrder $os): bool
    {
        if (! Schema::hasTable('payments')) {
            return false;
        }
        $liquido = Money::zero();
        foreach (DB::table('payments')->where('service_order_id', $os->id)->get(['type', 'amount']) as $linha) {
            $valor = Money::fromDecimalString((string) $linha->amount);
            $liquido = $linha->type === 'payment' ? $liquido->add($valor) : $liquido->subtract($valor);
        }

        return $liquido->isPositive();
    }
}
