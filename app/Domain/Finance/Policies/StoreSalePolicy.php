<?php

namespace App\Domain\Finance\Policies;

use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;

/** Vendas no balcao de peca, acessorio ou aparelho (D-42, D-50): administrador e atendente lancam; so administrador anula (senha recente na Action). */
final class StoreSalePolicy
{
    public function viewAny(User $ator): bool
    {
        return $ator->hasPermission(Permission::SaleRecord);
    }

    public function create(User $ator): bool
    {
        return $ator->hasPermission(Permission::SaleRecord);
    }

    public function void(User $ator, StoreSale $alvo): bool
    {
        return $ator->store_id === $alvo->store_id && $ator->hasPermission(Permission::SaleVoid);
    }
}
