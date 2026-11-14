<?php

namespace App\Domain\Customers\Actions;

use App\Domain\Customers\Data\CustomerData;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Altera um cliente da loja do ator; reautoriza sobre o registro carregado com o escopo da loja. */
class UpdateCustomer
{
    public function handle(User $ator, int $customerId, CustomerData $dados): Customer
    {
        return DB::transaction(function () use ($ator, $customerId, $dados): Customer {
            $c = Customer::query()->findOrFail($customerId);
            Gate::forUser($ator)->authorize('update', $c);
            $c->forceFill([
                'name' => $dados->name,
                'phone' => $dados->phone,
                'phone_digits' => $dados->phoneDigits,
                'whatsapp_phone' => $dados->whatsappPhone,
                'notes' => $dados->notes,
            ])->save();

            return $c;
        });
    }
}
