<?php

namespace App\Domain\Customers\Actions;

use App\Domain\Customers\Models\Customer;
use App\Domain\Customers\PhoneNumber;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/** Clientes da loja com o mesmo telefone normalizado (aviso de possivel duplicado; nao bloqueia). */
class FindPossibleDuplicates
{
    /** @return Collection<int, Customer> */
    public function handle(User $ator, string $telefone, ?int $exceptId = null): Collection
    {
        Gate::forUser($ator)->authorize('viewAny', Customer::class);
        $digitos = PhoneNumber::digits($telefone);
        if ($digitos === null) {
            return new Collection;
        }

        return Customer::query()
            ->where('phone_digits', $digitos)->whereNull('anonymized_at')
            ->when($exceptId !== null, fn ($q) => $q->where('id', '!=', $exceptId))
            ->orderBy('name')->limit(5)->get();
    }
}
