<?php

namespace App\Domain\Customers\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Customers\Data\CustomerData;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Cadastra um cliente na loja do ator. Telefone repetido nao bloqueia: o aviso vem de FindPossibleDuplicates. Fica na auditoria (D-55). */
class CreateCustomer
{
    public function __construct(private readonly RecordAuditEntry $auditoria) {}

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
                'address' => $dados->address,
                'created_by_user_id' => $ator->id,
            ])->save();
            $this->auditoria->handle($ator, AuditAction::CustomerCreated, $c->id, $c->public_id, null, [], $c->only(AuditAction::CustomerCreated->nameOnlyFields()));

            return $c;
        });
    }
}
