<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Tecnicos ativos da loja do ator (papel tecnico), em ordem alfabetica, para escolher na atribuicao. */
class ListAssignableTechnicians
{
    /** @return Collection<int, User> */
    public function handle(): Collection
    {
        return User::query()->where('status', 'active')
            ->whereIn('id', DB::table('user_roles')->where('role', Role::Technician->value)->select('user_id'))
            ->orderBy('name')->orderBy('id')->get(['id', 'name']);
    }
}
