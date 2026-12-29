<?php

namespace App\Domain\Stock\Policies;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Models\StockItem;

/** Estoque (D-50): administrador e atendente veem, cadastram e dao entrada; so o administrador ajusta o saldo. */
final class StockItemPolicy
{
    public function viewAny(User $ator): bool
    {
        return $ator->hasPermission(Permission::StockView);
    }

    public function view(User $ator, StockItem $item): bool
    {
        return $ator->store_id === $item->store_id && $ator->hasPermission(Permission::StockView);
    }

    public function create(User $ator): bool
    {
        return $ator->hasPermission(Permission::StockRecord);
    }

    public function record(User $ator, StockItem $item): bool
    {
        return $ator->store_id === $item->store_id && $ator->hasPermission(Permission::StockRecord);
    }

    /** D-118: apagar produto e do administrador; o suporte nunca apaga. */
    public function remove(User $ator, StockItem $item): bool
    {
        return ! $ator->isSupport() && $this->adjust($ator, $item);
    }

    public function adjust(User $ator, StockItem $item): bool
    {
        return $ator->store_id === $item->store_id && $ator->hasPermission(Permission::StockAdjust);
    }
}
