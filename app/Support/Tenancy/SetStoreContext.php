<?php

namespace App\Support\Tenancy;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Support\Security\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de requisicao: abre a transacao e define app.store_id a partir da SESSAO autenticada no
 * servidor (AGENTS.md secao 7). Sem loja na sessao, a requisicao segue sem contexto e todo acesso a dado
 * de loja falha fechado. O login (lote 1.4) grava a chave SESSION_KEY depois de validar o usuario.
 * Loja suspensa ou inexistente: 403 e a sessao perde a loja (D-13).
 */
final class SetStoreContext
{
    public const SESSION_KEY = 'tenancy.store_id';

    public function __construct(
        private readonly StoreContext $context,
        private readonly StoreStatusGuard $status,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $valor = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;
        if ($valor === null) {
            return $next($request);
        }
        if (! is_int($valor) || $valor < 1) {
            abort(403);
        }
        if (! $this->status->isActive($valor)) {
            $request->session()->forget(self::SESSION_KEY);
            SecurityLog::write(SecurityEventSeverity::Warning, SecurityEventType::SuspendedStoreBlocked->value, ['store_id' => $valor, 'channel' => 'http']);
            abort(403);
        }

        return $this->context->run($valor, fn (): Response => $next($request));
    }
}
