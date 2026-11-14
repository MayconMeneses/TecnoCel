<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Regras comuns da gestao de usuarios: permissao, mesma loja, senha recente, ninguem age sobre si e ultimo administrador. */
final class UserAdminGuard
{
    public static function authorize(User $ator, ?User $alvo = null): void
    {
        if (! $ator->hasPermission(Permission::UsersManage) || ($alvo !== null && $alvo->store_id !== $ator->store_id)) {
            throw new AuthorizationException('Sem permissão para gerir usuários.');
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }
    }

    public static function notSelf(User $ator, User $alvo, string $campo, string $mensagem): void
    {
        if ($ator->id === $alvo->id) {
            throw ValidationException::withMessages([$campo => $mensagem]);
        }
    }

    /** A loja nunca fica sem administrador ativo (PERMISSIONS_MATRIX secao 2). Chamar dentro de transacao. */
    public static function keepsAnAdministrator(User $alvo): void
    {
        // Trava as linhas dos outros administradores ativos (o app tem UPDATE em users, nao em user_roles).
        $outros = DB::table('users')
            ->where('status', 'active')
            ->where('id', '!=', $alvo->id)
            ->whereIn('id', fn ($q) => $q->select('user_id')->from('user_roles')->where('role', Role::Administrator->value))
            ->lockForUpdate()
            ->pluck('id');
        if ($outros->isEmpty()) {
            throw ValidationException::withMessages(['user' => 'A loja precisa ter ao menos um administrador ativo.']);
        }
    }
}
