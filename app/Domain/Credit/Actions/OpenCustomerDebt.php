<?php

namespace App\Domain\Credit\Actions;

use App\Domain\Credit\CreditSplit;
use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Abre o fiado de uma venda ou de um fechamento do carrinho (D-72). Chamada dentro da transacao da venda, depois de
 * gravar a venda: a divida nasce junto ou nada nasce.
 */
final class OpenCustomerDebt
{
    public function handle(User $ator, Customer $cliente, CreditSplit $divisao, string $descricao, ?int $vendaId = null, ?int $checkoutId = null): CustomerDebt
    {
        $divida = (new CustomerDebt)->forceFill([
            'store_id' => $ator->store_id,
            'public_id' => (string) Str::uuid(),
            'customer_id' => $cliente->id,
            'store_sale_id' => $vendaId,
            'checkout_id' => $checkoutId,
            'description' => Str::limit($descricao, 297),
            'amount' => $divisao->credit,
            'due_on' => $divisao->dueOn?->format('Y-m-d'),
            'opened_at' => Carbon::now(),
            'created_by_user_id' => $ator->id,
        ]);
        $divida->save();

        return $divida;
    }
}
