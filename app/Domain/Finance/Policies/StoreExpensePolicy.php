<?php

namespace App\Domain\Finance\Policies;

use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;

/** Despesas gerais da loja (D-42, PERMISSIONS_MATRIX): so administrador lanca e anula; a senha recente e conferida na Action. */
final class StoreExpensePolicy
{
    public function viewAny(User $ator): bool
    {
        return $ator->hasPermission(Permission::ExpenseRecord);
    }

    public function create(User $ator): bool
    {
        return $ator->hasPermission(Permission::ExpenseRecord);
    }

    public function void(User $ator, StoreExpense $alvo): bool
    {
        return $ator->store_id === $alvo->store_id && $ator->hasPermission(Permission::ExpenseVoid);
    }
}
