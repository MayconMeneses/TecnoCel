<?php

namespace App\Http\Middleware;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Licensing\BillingStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\SupportMode\SupportWrites;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Loja bloqueada por falta de pagamento (D-86, T-22): lista fechada do que ainda abre. Telas: "Sua mensalidade" e as OS
 * em consulta (com anexos, termo e aviso de entrega). O resto da lista e o minimo para chegar ate elas e sair (conta,
 * troca de senha obrigatoria, MFA, logout, sair do suporte). Escrita: so a da propria lista; no Livewire, so a chamada
 * que nao grava nada (SupportWrites::classify devolve lista vazia). As permissoes ja vem cortadas (BillingBlock) e as
 * Policies continuam sendo o controle principal; esta lista e a defesa por cima. Fora do bloqueio, nada muda.
 */
final class EnforceBillingBlock
{
    private const TELAS = ['mensalidade', 'ordens.index', 'ordens.show', 'ordens.entregas', 'ordens.termo', 'ordens.comprovante', 'anexos.baixar',
        'conta.seguranca', 'password.confirm', 'suporte.encerrado', 'manifesto', 'loja.logo'];

    private const ESCRITAS = ['mensalidade.pagar', 'logout', 'suporte.sair', 'csp.report'];

    /** Pagina inicial publica, troca de senha obrigatoria (o POST nao tem nome) e o Fortify: cadastro e confirmacao do TOTP e da senha (o
     * administrador bloqueado continua obrigado ao MFA). */
    private const CAMINHOS = ['/', 'senha/trocar', 'user/*'];

    public function __construct(private readonly BillingStatus $cobranca) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || ! $this->cobranca->blocked($user->store_id) || $this->liberada($request)) {
            return $next($request);
        }
        if (! $request->isMethodSafe() || $request->expectsJson() || $request->hasHeader('X-Livewire')) {
            abort(403, 'Loja bloqueada por falta de pagamento: só a mensalidade e a consulta das ordens de serviço estão abertas.');
        }
        if ($user->can(Permission::BillingView->value)) {
            return redirect()->route('mensalidade');
        }
        if ($user->can('viewAny', ServiceOrder::class)) {
            return redirect()->route('ordens.index');
        }
        abort(403, 'Loja bloqueada por falta de pagamento. Fale com o administrador da loja.');
    }

    private function liberada(Request $request): bool
    {
        $rota = (string) $request->route()?->getName();
        if ($request->is(self::CAMINHOS)) {
            return true;
        }
        if ($request->isMethodSafe()) {
            return in_array($rota, self::TELAS, true);
        }
        if (in_array($rota, self::ESCRITAS, true)) {
            return true;
        }

        return str_ends_with($rota, 'livewire.update') && SupportWrites::classify($rota, $request->input('components')) === [];
    }
}
