<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Data\NewUserResult;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\TemporaryPassword;
use Illuminate\Support\Facades\DB;

/** Nova senha temporaria (exibida uma vez, troca obrigatoria) e sessoes derrubadas. Auditado, sem a senha. */
class ResetUserPassword
{
    public function __construct(private readonly RecordAuthEvent $events, private readonly RevokeUserSessions $sessions) {}

    public function handle(User $ator, User $alvo): NewUserResult
    {
        UserAdminGuard::authorize($ator, $alvo);
        UserAdminGuard::notSelf($ator, $alvo, 'user', 'Use a troca de senha da sua conta.');
        $senha = TemporaryPassword::generate();

        DB::transaction(function () use ($ator, $alvo, $senha): void {
            $alvo->forceFill(['password' => $senha, 'password_must_change' => true])->save();
            $this->sessions->handle($alvo->id);
            $this->events->handle(SecurityEventType::UserPasswordReset, $ator->store_id, $ator->id, ['target_id' => $alvo->id], SecurityEventSeverity::Warning);
        });

        return new NewUserResult($alvo, $senha);
    }
}
