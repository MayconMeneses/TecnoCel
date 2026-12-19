<?php

namespace App\Http\Controllers\Support;

use App\Domain\SupportMode\Actions\EndSupportSession;
use App\Domain\SupportMode\Actions\StartSupportSession;
use App\Domain\SupportMode\Data\SupportSession;
use App\Domain\SupportMode\SupportEntryFailed;
use App\Support\Tenancy\SetStoreContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Entrada e saida do Modo Suporte (D-81, T-21). O token vem no fragmento do link, que o navegador nunca envia: a tela
 * le e manda por POST. Estas rotas ficam fora do contexto de loja (sem transacao), porque chamam o Master.
 */
final class SupportEntryController
{
    public function show(): View
    {
        return view('support.entrar');
    }

    public function enter(Request $request, StartSupportSession $iniciar): View|RedirectResponse
    {
        $dados = $request->validate([
            'token' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{20,200}$/'],
            'cliente' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ]);
        // Quem estava logado neste navegador sai antes: a sessao de suporte nunca herda a conta de ninguem.
        if (Auth::check()) {
            $this->sair($request);
        }
        try {
            [$user, $sessao] = $iniciar->handle($dados['token'], (int) $dados['cliente']);
        } catch (SupportEntryFailed $falha) {
            return view('support.entrar', ['erro' => $falha->reason === 'unavailable'
                ? 'Não foi possível confirmar o acesso com o painel agora. Tente gerar outro link em instantes.'
                : 'Link de suporte inválido, já usado ou vencido. Gere outro link no painel.']);
        }
        $request->session()->regenerate();
        Auth::login($user);
        $request->session()->put(SetStoreContext::SESSION_KEY, $sessao->storeId);
        $sessao->save($request->session());

        return redirect()->route('painel');
    }

    public function leave(Request $request, EndSupportSession $encerrar): View
    {
        $sessao = SupportSession::from($request->session());
        if ($sessao !== null) {
            $encerrar->handle($sessao, 'saiu');
        }
        $this->sair($request);

        return view('support.encerrado');
    }

    private function sair(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
