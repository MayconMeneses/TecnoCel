<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Troca os papeis de um usuario da loja. Ninguem altera o proprio papel; gera eventos e derruba as sessoes do alvo. */
class ChangeUserRoles
{
    public function __construct(private readonly RecordAuthEvent $events, private readonly RevokeUserSessions $sessions) {}

    /** @param  list<Role>  $novos */
    public function handle(User $ator, User $alvo, array $novos): void
    {
        UserAdminGuard::authorize($ator, $alvo);
        UserAdminGuard::notSelf($ator, $alvo, 'roles', 'Você não pode alterar os próprios papéis.');
        if ($novos === []) {
            throw ValidationException::withMessages(['roles' => 'Escolha ao menos um papel.']);
        }

        DB::transaction(function () use ($ator, $alvo, $novos): void {
            $atuais = $alvo->roles();
            $valoresNovos = array_map(fn (Role $r) => $r->value, $novos);
            $incluir = array_filter($novos, fn (Role $r) => ! in_array($r, $atuais, true));
            $remover = array_filter($atuais, fn (Role $r) => ! in_array($r->value, $valoresNovos, true));
            if ($incluir === [] && $remover === []) {
                return;
            }
            if (in_array(Role::Administrator, $remover, true)) {
                UserAdminGuard::keepsAnAdministrator($alvo);
            }
            foreach ($remover as $papel) {
                DB::table('user_roles')->where('user_id', $alvo->id)->where('role', $papel->value)->delete();
                $this->events->handle(SecurityEventType::RoleRevoked, $ator->store_id, $ator->id, ['target_id' => $alvo->id, 'role' => $papel->value]);
            }
            foreach ($incluir as $papel) {
                DB::table('user_roles')->insert([
                    'store_id' => $ator->store_id, 'user_id' => $alvo->id, 'role' => $papel->value, 'granted_by_user_id' => $ator->id,
                ]);
                $this->events->handle(SecurityEventType::RoleGranted, $ator->store_id, $ator->id, ['target_id' => $alvo->id, 'role' => $papel->value]);
            }
            $this->sessions->handle($alvo->id);
        });
        $alvo->forgetRoles();
    }
}
