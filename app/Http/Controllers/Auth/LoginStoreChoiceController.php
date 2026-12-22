<?php

namespace App\Http\Controllers\Auth;

use App\Http\Auth\AuthenticateUser;
use App\Http\Auth\LoginStoreChoice;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\SetStoreContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\View\View;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable;

/** "Em qual loja voce quer entrar?" (D-96). O resto do caminho e o mesmo do login: MFA da loja, sessao nova e painel. */
final class LoginStoreChoiceController extends Controller
{
    public function create(Request $request, LoginStoreChoice $choice): View|RedirectResponse
    {
        $lojas = $choice->options($request);

        return $lojas === [] ? redirect()->route('login') : view('auth.store-choice', ['lojas' => $lojas]);
    }

    public function store(Request $request, LoginStoreChoice $choice): mixed
    {
        $dados = $request->validate(['store' => ['required', 'integer', 'min:1']]);
        $usuario = $choice->take($request, (int) $dados['store']);
        if ($usuario === null) {
            return redirect()->route('login')->withErrors(['email' => 'A escolha venceu. Entre de novo.']);
        }
        $request->session()->put(SetStoreContext::SESSION_KEY, $usuario->store_id);
        $request->attributes->set(AuthenticateUser::ATTRIBUTE, $usuario);

        return app(Pipeline::class)->send($request)
            ->through([RedirectsIfTwoFactorAuthenticatable::class, AttemptToAuthenticate::class, PrepareAuthenticatedSession::class])
            ->then(fn () => app(LoginResponse::class));
    }
}
