<?php

namespace App\Domain\Identity\Policies;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;

/** Gestao de usuarios da propria loja. So consulta Permission, nunca o nome do papel. O usuario Suporte (T-21) fica fora. */
final class UserPolicy
{
    public function viewAny(User $ator): bool
    {
        return $ator->hasPermission(Permission::UsersView);
    }

    public function view(User $ator, User $alvo): bool
    {
        return $ator->hasPermission(Permission::UsersView) && $ator->store_id === $alvo->store_id && $alvo->status !== 'deleted' && ! $alvo->isSupport();
    }

    public function create(User $ator): bool
    {
        return $ator->hasPermission(Permission::UsersManage);
    }

    public function update(User $ator, User $alvo): bool
    {
        return $ator->hasPermission(Permission::UsersManage) && $ator->store_id === $alvo->store_id && $alvo->status !== 'deleted' && ! $alvo->isSupport();
    }
}
