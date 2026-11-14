<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;

/** Desativa o usuario (nunca apaga: o historico aponta para ele). Derruba as sessoes. */
class DeactivateUser
{
    public function __construct(private readonly RecordAuthEvent $events, private readonly RevokeUserSessions $sessions) {}

    public function handle(User $ator, User $alvo): void
    {
        UserAdminGuard::authorize($ator, $alvo);
        UserAdminGuard::notSelf($ator, $alvo, 'user', 'Você não pode desativar a si mesmo.');

        DB::transaction(function () use ($ator, $alvo): void {
            if ($alvo->status === 'inactive') {
                return;
            }
            if (in_array(Role::Administrator, $alvo->roles(), true)) {
                UserAdminGuard::keepsAnAdministrator($alvo);
            }
            $alvo->forceFill(['status' => 'inactive'])->save();
            $this->sessions->handle($alvo->id);
            $this->events->handle(SecurityEventType::UserDeactivated, $ator->store_id, $ator->id, ['target_id' => $alvo->id], SecurityEventSeverity::Warning);
        });
    }
}
