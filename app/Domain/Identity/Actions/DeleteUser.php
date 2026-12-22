<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Exclui o usuario (D-92), sem volta: sai da lista, perde papeis, senha e segundo fator, as sessoes caem e o e-mail fica
 * livre para outro cadastro. A linha e o nome continuam, porque OS, vendas e auditoria apontam para quem fez.
 */
class DeleteUser
{
    public function __construct(private readonly RecordAuthEvent $events, private readonly RevokeUserSessions $sessions) {}

    public function handle(User $ator, User $alvo): void
    {
        UserAdminGuard::authorize($ator, $alvo);
        UserAdminGuard::notSelf($ator, $alvo, 'user', 'Você não pode excluir a si mesmo.');

        DB::transaction(function () use ($ator, $alvo): void {
            if ($alvo->status === 'deleted') {
                return;
            }
            if (in_array(Role::Administrator, $alvo->roles(), true)) {
                UserAdminGuard::keepsAnAdministrator($alvo);
            }
            DB::table('user_roles')->where('user_id', $alvo->id)->delete();
            $alvo->forceFill([
                'status' => 'deleted',
                'email' => "excluido-{$alvo->id}@excluido.invalid",
                'password' => Str::random(64),
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'remember_token' => null,
            ])->save();
            $this->sessions->handle($alvo->id);
            $this->events->handle(SecurityEventType::UserDeleted, $ator->store_id, $ator->id, ['target_id' => $alvo->id], SecurityEventSeverity::Warning);
        });
        $alvo->forgetRoles();
    }
}
