<?php

namespace App\Domain\Customers\Policies;

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;

/** Clientes da propria loja. So consulta Permission, nunca o nome do papel. */
final class CustomerPolicy
{
    public function viewAny(User $ator): bool
    {
        return $ator->hasPermission(Permission::CustomersView);
    }

    public function view(User $ator, Customer $alvo): bool
    {
        return $ator->hasPermission(Permission::CustomersView) && $ator->store_id === $alvo->store_id;
    }

    public function create(User $ator): bool
    {
        return $ator->hasPermission(Permission::CustomersManage);
    }

    public function update(User $ator, Customer $alvo): bool
    {
        return $ator->hasPermission(Permission::CustomersManage) && $ator->store_id === $alvo->store_id;
    }
}
