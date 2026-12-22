<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Usuarios da loja do ator (escopo global e RLS) com seus papeis; os excluidos (D-92) ficam fora. */
class ListUsers
{
    /** @return list<array{id: int, name: string, email: string, active: bool, mfa: bool, self: bool, roles: list<Role>}> */
    public function handle(User $ator): array
    {
        Gate::forUser($ator)->authorize('viewAny', User::class);
        $porUsuario = [];
        foreach (DB::table('user_roles')->get(['user_id', 'role']) as $linha) {
            $papel = Role::tryFrom((string) $linha->role);
            if ($papel !== null) {
                $porUsuario[(int) $linha->user_id][] = $papel;
            }
        }
        $lista = [];
        foreach (User::query()->where('kind', 'staff')->where('status', '!=', 'deleted')->orderBy('name')->get() as $u) {
            $lista[] = [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'active' => $u->status === 'active',
                'mfa' => $u->hasConfirmedTwoFactor(), 'self' => $u->id === $ator->id, 'roles' => $porUsuario[$u->id] ?? [],
            ];
        }

        return $lista;
    }
}
