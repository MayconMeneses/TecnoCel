<?php

namespace App\Domain\Credit\Actions;

use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Finance\Models\StoreSale;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Anulacao de venda com fiado (D-72). Linha de carrinho com fiado nao se anula sozinha (a divida e do carrinho todo).
 * Venda avulsa com fiado: so anula se nada da divida foi recebido nem abatido, e a divida fecha como "venda anulada";
 * dinheiro ja recebido do fiado nao tem devolucao no sistema. Chamar dentro da transacao da anulacao.
 */
final class CloseDebtOnSaleVoid
{
    public function handle(StoreSale $venda): void
    {
        if ($venda->checkout_id !== null) {
            if ($venda->credit_amount->isPositive()) {
                throw ValidationException::withMessages(['voidReason' => 'Esta venda saiu de um carrinho com fiado: o fiado é do carrinho todo e não se anula por item.']);
            }

            return;
        }
        $divida = CustomerDebt::query()->where('store_sale_id', $venda->id)->lockForUpdate()->first();
        if ($divida === null || $divida->closed_at !== null) {
            return;
        }
        if ($divida->receipts()->exists() || $divida->writeoffs()->exists()) {
            throw ValidationException::withMessages(['voidReason' => 'O fiado desta venda já tem pagamento ou abatimento: não dá para anular a venda.']);
        }
        $divida->forceFill(['closed_at' => Carbon::now(), 'closed_reason' => 'venda_anulada'])->save();
    }
}
