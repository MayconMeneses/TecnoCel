<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\Actions\ActivateLogin;
use App\Domain\Identity\Activation\ActivationLink;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/**
 * Link de ativacao (D-109). O codigo vem no fragmento (#token=...), que o navegador nunca envia sozinho: abrir a pagina
 * nao gasta o link nem o deixa em registro de acesso. Quem gasta e o envio da senha.
 */
final class LoginActivationController extends Controller
{
    public function create(): Response
    {
        return response()->view('auth.activate')->withHeaders(['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    public function store(Request $request, ActivateLogin $ativar): RedirectResponse
    {
        $dados = $request->validate([
            'token' => ['required', 'string', 'regex:/^'.ActivationLink::PATTERN.'$/D'],
            'password' => ['required', 'string', 'max:1024', 'confirmed', Password::min(12)],
        ], ['token.*' => 'Este link está incompleto. Abra de novo o link que você recebeu.']);

        if (! $ativar->handle($dados['token'], $dados['password'])) {
            return back()->withErrors(['token' => 'Este link venceu ou já foi usado. Se você já criou a senha, entre normalmente. Senão, peça um link novo a quem enviou este.']);
        }
        // Quem estava logado neste navegador sai: a conta nova entra pela tela de entrada.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Senha criada. Entre com o seu e-mail e a senha nova.');
    }
}
