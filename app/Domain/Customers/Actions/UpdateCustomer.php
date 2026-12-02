<?php

namespace App\Domain\Customers\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Customers\Data\CustomerData;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Altera um cliente da loja do ator; reautoriza sobre o registro carregado com o escopo da loja. Fica na auditoria (D-55). */
class UpdateCustomer
{
    public function __construct(private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, int $customerId, CustomerData $dados): Customer
    {
        return DB::transaction(function () use ($ator, $customerId, $dados): Customer {
            $c = Customer::query()->lockForUpdate()->findOrFail($customerId);
            Gate::forUser($ator)->authorize('update', $c);
            if ($c->anonymized_at !== null) {
                throw ValidationException::withMessages(['name' => 'Este cliente foi excluído e não pode ser alterado.']);
            }
            $antes = $c->only(AuditAction::CustomerUpdated->nameOnlyFields());
            $c->forceFill([
                'name' => $dados->name,
                'phone' => $dados->phone,
                'phone_digits' => $dados->phoneDigits,
                'whatsapp_phone' => $dados->whatsappPhone,
                'notes' => $dados->notes,
                'address' => $dados->address,
            ])->save();
            $this->auditoria->handle($ator, AuditAction::CustomerUpdated, $c->id, $c->public_id, null, $antes, $c->only(AuditAction::CustomerUpdated->nameOnlyFields()));

            return $c;
        });
    }
}
