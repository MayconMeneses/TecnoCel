<?php

namespace App\Domain\Identity\Listeners;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Actions\RecordAuthEvent;
use App\Domain\Identity\Models\User;
use App\Support\Tenancy\SetStoreContext;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Eventos de login, logout e MFA em security_events (SEC-024). Nao registra a falha de senha: AuthenticateUser
 * ja a grava com a loja correta. Resolve as dependencias a cada evento (nada de estado entre requisicoes).
 */
final class RecordAuthEvents
{
    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, [self::class, 'login']);
        $events->listen(Logout::class, fn (Logout $e) => $e->user instanceof User && $e->user->isSupport() ? null : $this->registrar(SecurityEventType::Logout, $e->user));
        $events->listen(TwoFactorAuthenticationChallenged::class, fn (TwoFactorAuthenticationChallenged $e) => $this->registrar(SecurityEventType::MfaChallenged, $e->user));
        $events->listen(TwoFactorAuthenticationFailed::class, fn (TwoFactorAuthenticationFailed $e) => $this->registrar(SecurityEventType::MfaFailed, $e->user, SecurityEventSeverity::Warning));
        $events->listen(RecoveryCodeReplaced::class, fn (RecoveryCodeReplaced $e) => $this->registrar(SecurityEventType::MfaRecoveryCodeUsed, $e->user, SecurityEventSeverity::Warning));
        $events->listen(TwoFactorAuthenticationEnabled::class, fn (TwoFactorAuthenticationEnabled $e) => $this->registrar(SecurityEventType::MfaEnabled, $e->user));
        $events->listen(TwoFactorAuthenticationConfirmed::class, fn (TwoFactorAuthenticationConfirmed $e) => $this->registrar(SecurityEventType::MfaConfirmed, $e->user));
        $events->listen(TwoFactorAuthenticationDisabled::class, fn (TwoFactorAuthenticationDisabled $e) => $this->registrar(SecurityEventType::MfaDisabled, $e->user, SecurityEventSeverity::Warning));
        $events->listen(RecoveryCodesGenerated::class, fn (RecoveryCodesGenerated $e) => $this->registrar(SecurityEventType::MfaRecoveryCodesGenerated, $e->user));
    }

    public function login(Login $evento): void
    {
        $usuario = $evento->user;
        // O usuario Suporte entra pelo link do Master (T-21): a entrada fica em support_session_started, nao em login.
        if (! $usuario instanceof User || $usuario->isSupport()) {
            return;
        }
        if (request()->hasSession()) {
            request()->session()->put(SetStoreContext::SESSION_KEY, $usuario->store_id);
        }
        $eventos = app(RecordAuthEvent::class);
        $eventos->inStore($usuario->store_id, function () use ($usuario, $eventos): void {
            $usuario->forceFill(['last_login_at' => now()])->save();
            $eventos->handle(SecurityEventType::LoginSucceeded, $usuario->store_id, $usuario->id);
        });
    }

    private function registrar(SecurityEventType $tipo, mixed $usuario, SecurityEventSeverity $severidade = SecurityEventSeverity::Info): void
    {
        if ($usuario instanceof User) {
            app(RecordAuthEvent::class)->handle($tipo, $usuario->store_id, $usuario->id, [], $severidade);
        }
    }
}
