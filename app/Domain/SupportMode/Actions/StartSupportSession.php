<?php

namespace App\Domain\SupportMode\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Models\User;
use App\Domain\Licensing\Gateways\MasterApiGateway;
use App\Domain\SupportMode\Data\SupportSession;
use App\Domain\SupportMode\SupportAccess;
use App\Domain\SupportMode\SupportEntryFailed;
use App\Domain\SupportMode\SupportLinkLookup;
use App\Support\Tenancy\StoreContext;
use Illuminate\Support\Facades\DB;

/**
 * Entrada pelo link do Master (D-81, T-21): acha a loja pelo cliente, resgata o token com a chave dela (fora de
 * transacao) e so entao grava a sessao local, o usuario Suporte e a Auditoria. O modo comeca em "leitura": o que vale
 * e o que o checkSession disser.
 */
final class StartSupportSession
{
    public function __construct(
        private readonly SupportLinkLookup $links,
        private readonly MasterApiGateway $master,
        private readonly StoreContext $context,
        private readonly EnsureSupportUser $suporte,
        private readonly RecordAuditEntry $auditoria,
        private readonly RecordSecurityEvent $eventos,
    ) {}

    /** @return array{0: User, 1: SupportSession} */
    public function handle(string $token, int $clientId): array
    {
        $ligacao = $this->links->find($clientId);
        if ($ligacao === null) {
            $this->recusar(null, 'link');
        }
        $resposta = $this->master->mutation($ligacao['api_key'], 'support.redeem', ['token' => $token]);
        if ($resposta->status === 0 || $resposta->status >= 500) {
            $this->recusar($ligacao['store_id'], 'master', 'unavailable');
        }
        $d = $resposta->ok() ? $resposta->data : null;
        $email = is_array($d) && is_string($d['platformAdminEmail'] ?? null) ? mb_strtolower($d['platformAdminEmail']) : '';
        if (! is_array($d) || ! is_int($d['supportSessionId'] ?? null) || $d['supportSessionId'] < 1 || ! is_int($d['expiresAt'] ?? null)
            || $d['expiresAt'] <= (int) (microtime(true) * 1000) || filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 254) {
            $this->recusar($ligacao['store_id'], 'resgate_'.$resposta->status);
        }

        // A mesma sessao do Master nao entra duas vezes (o token e de uso unico; repetida e reenvio).
        if ($this->context->run($ligacao['store_id'], fn () => DB::table('support_sessions')->where('master_session_id', $d['supportSessionId'])->exists())) {
            $this->recusar($ligacao['store_id'], 'sessao_repetida');
        }

        return $this->context->run($ligacao['store_id'], function () use ($ligacao, $d, $email): array {
            $loja = $ligacao['store_id'];
            $user = $this->suporte->handle($loja);
            $local = (int) DB::table('support_sessions')->insertGetId([
                'store_id' => $loja, 'master_session_id' => $d['supportSessionId'], 'support_user_id' => $user->id,
                'platform_admin_email' => $email, 'expires_at' => date('Y-m-d H:i:sP', intdiv($d['expiresAt'], 1000)),
            ]);
            app(SupportAccess::class)->grant([], $local);
            $this->auditoria->handle($user, AuditAction::SupportStarted, $local, null, $email, [], []);
            $this->eventos->handle(DB::connection(), SecurityEventType::SupportSessionStarted, $loja, ['support_id' => $local], SecurityEventSeverity::Warning, $user->id);

            return [$user, new SupportSession($local, $d['supportSessionId'], $loja, $email, $d['expiresAt'])];
        });
    }

    private function recusar(?int $loja, string $motivo, string $tipo = 'invalid'): never
    {
        $gravar = fn () => $this->eventos->handle(DB::connection(), SecurityEventType::SupportEntryRejected, $loja, ['reason' => $motivo], SecurityEventSeverity::Warning);
        $loja === null ? $gravar() : $this->context->run($loja, $gravar);

        throw new SupportEntryFailed($tipo);
    }
}
