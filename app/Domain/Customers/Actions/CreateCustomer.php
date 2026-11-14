<?php

namespace App\Domain\Customers\Actions;

use App\Domain\Customers\Data\CustomerData;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Cadastra um cliente na loja do ator. Telefone repetido nao bloqueia: o aviso vem de FindPossibleDuplicates. */
class CreateCustomer
{
    public function handle(User $ator, CustomerData $dados): Customer
    {
        Gate::forUser($ator)->authorize('create', Customer::class);

        return DB::transaction(function () use ($ator, $dados): Customer {
            $c = new Customer;
            $c->forceFill([
                'public_id' => (string) Str::uuid(),
                'name' => $dados->name,
                'phone' => $dados->phone,
                'phone_digits' => $dados->phoneDigits,
                'whatsapp_phone' => $dados->whatsappPhone,
                'notes' => $dados->notes,
                'created_by_user_id' => $ator->id,
            ])->save();

            return $c;
        });
    }
}
