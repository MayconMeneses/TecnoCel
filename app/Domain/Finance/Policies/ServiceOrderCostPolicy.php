<?php

namespace App\Domain\Finance\Policies;

use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;

/**
 * Custos diretos da OS (PERMISSIONS_MATRIX secoes 3 e 5): so quem tem cost.record ve e lanca (o atendente nao ve
 * custos, regra 4; o tecnico nao ve valores, regra 2); anular exige cost.void. Consulta so Permission. A senha
 * recente da anulacao (REAUTH) e conferida na Action.
 */
final class ServiceOrderCostPolicy
{
    public function viewAny(User $ator, ServiceOrder $os): bool
    {
        return $ator->store_id === $os->store_id && $ator->hasPermission(Permission::CostRecord);
    }

    public function create(User $ator, ServiceOrder $os): bool
    {
        return $ator->store_id === $os->store_id && $ator->hasPermission(Permission::CostRecord);
    }

    public function void(User $ator, ServiceOrderCost $alvo): bool
    {
        return $ator->store_id === $alvo->store_id && $ator->hasPermission(Permission::CostVoid);
    }
}
