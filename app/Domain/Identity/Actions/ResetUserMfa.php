<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;

/** Perda do dispositivo: outro administrador limpa o TOTP; o usuario cadastra de novo no proximo acesso. Auditado. */
class ResetUserMfa
{
    public function __construct(private readonly RecordAuthEvent $events, private readonly RevokeUserSessions $sessions) {}

    public function handle(User $ator, User $alvo): void
    {
        UserAdminGuard::authorize($ator, $alvo);
        UserAdminGuard::notSelf($ator, $alvo, 'user', 'Use a tela de segurança da conta para o seu próprio acesso.');

        DB::transaction(function () use ($ator, $alvo): void {
            $alvo->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
            $this->sessions->handle($alvo->id);
            $this->events->handle(SecurityEventType::UserMfaReset, $ator->store_id, $ator->id, ['target_id' => $alvo->id], SecurityEventSeverity::Warning);
        });
    }
}
