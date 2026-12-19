<?php

namespace App\Http\Middleware;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Licensing\BillingStatus;
use App\Domain\Licensing\Gateways\MasterApiGateway;
use App\Domain\SupportMode\Actions\EndSupportSession;
use App\Domain\SupportMode\Data\SupportSession;
use App\Domain\SupportMode\SupportAccess;
use App\Domain\SupportMode\SupportLinkLookup;
use App\Domain\SupportMode\SupportWrites;
use App\Support\Tenancy\StoreContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guarda do Modo Suporte (D-81, T-21). Roda antes do SetStoreContext, fora da transacao da loja, porque fala com o
 * Master: confere a sessao (support.checkSession, no maximo a cada 15 s) e, antes de qualquer escrita, pede o
 * support.logWrite. Master sem resposta, sessao encerrada ou vencida: o suporte sai (falha fechada). Escrita fora da
 * lista, em modo leitura ou sem accepted === true: 403, sem gravar nada. Loja bloqueada por falta de pagamento (D-86):
 * o suporte so le, mesmo em "alteracao", e a escrita e recusada antes do logWrite (o Master nao registra o que nao houve).
 */
final class SupportGuard
{
    private const CACHE_SEGUNDOS = 15;

    public function __construct(
        private readonly SupportLinkLookup $links,
        private readonly MasterApiGateway $master,
        private readonly EndSupportSession $encerrar,
        private readonly SupportAccess $acesso,
        private readonly StoreContext $context,
        private readonly RecordSecurityEvent $eventos,
        private readonly BillingStatus $cobranca,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $sessao = $request->hasSession() ? SupportSession::from($request->session()) : null;
        if ($sessao === null) {
            return $next($request);
        }
        $agora = now()->getTimestamp();
        if ($sessao->expiresAtMs <= $agora * 1000) {
            return $this->derrubar($request, $sessao, 'expirou');
        }
        $chave = $this->links->key($sessao->storeId);
        if ($agora - $sessao->checkedAt >= self::CACHE_SEGUNDOS) {
            $resposta = $chave === null ? null : $this->master->mutation($chave, 'support.checkSession', ['supportSessionId' => $sessao->masterId]);
            if ($resposta === null || ! $resposta->ok() || ($resposta->data['active'] ?? null) !== true) {
                return $this->derrubar($request, $sessao, $resposta !== null && $resposta->status === 200 ? 'encerrada' : 'sem_master');
            }
            $sessao = $sessao->checked(is_string($resposta->data['mode'] ?? null) ? $resposta->data['mode'] : 'leitura', $agora);
            $sessao->save($request->session());
        }

        $escritas = [];
        $alteracao = $sessao->canWrite() && ! $this->cobranca->blocked($sessao->storeId);
        if (! $request->isMethodSafe()) {
            $escritas = SupportWrites::classify((string) $request->route()?->getName(), $request->input('components'));
            if ($escritas === null || ($escritas !== [] && ! $alteracao)) {
                $this->recusar($sessao, $escritas === null ? 'fora_da_lista' : ($sessao->canWrite() ? 'loja_bloqueada' : 'modo_leitura'));
            }
            foreach ($escritas as $e) {
                $aceita = $chave !== null && ($this->master->mutation($chave, 'support.logWrite', [
                    'supportSessionId' => $sessao->masterId, 'procedurePath' => $e['path'],
                    'summary' => SupportWrites::summary($e),
                ])->data['accepted'] ?? null) === true;
                if (! $aceita) {
                    // Uma recusa do Master limpa o cache: a proxima requisicao confere a sessao de novo.
                    $sessao->checked($sessao->mode, 0)->save($request->session());

                    $this->recusar($sessao, 'log_recusado');
                }
            }
        }
        // Em "alteracao" as telas do estoque abrem com os botoes; a gravacao continua presa a lista e ao logWrite acima.
        $this->acesso->start($sessao->localId, $alteracao, $escritas !== []);
        // O Suporte nao tem senha: a tela de "confirme sua senha" (password.confirm) nao vale para ele. A reautenticacao
        // dele e a sessao conferida no Master e a senha do administrador ao liberar a area; as telas seguem presas as
        // permissoes (area liberada) e, nas acoes, a RecentPasswordConfirmation so aceita a escrita registrada no Master.
        $request->session()->put('auth.password_confirmed_at', $agora);

        return $next($request);
    }

    private function derrubar(Request $request, SupportSession $sessao, string $motivo): Response
    {
        $this->encerrar->handle($sessao, $motivo);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->hasHeader('X-Livewire') || $request->expectsJson()
            ? response()->json(['message' => 'Sessão de suporte encerrada.'], 401)
            : redirect()->route('suporte.encerrado');
    }

    private function recusar(SupportSession $sessao, string $motivo): never
    {
        $this->context->run($sessao->storeId, fn () => $this->eventos->handle(DB::connection(), SecurityEventType::SupportWriteRefused,
            $sessao->storeId, ['support_id' => $sessao->localId, 'reason' => $motivo], SecurityEventSeverity::Warning));
        abort(403, 'O suporte não pode fazer esta alteração.');
    }
}
