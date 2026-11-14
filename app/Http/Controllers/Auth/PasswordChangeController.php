<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\Actions\ChangeOwnPassword;
use App\Domain\Identity\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

final class PasswordChangeController extends Controller
{
    public function create(): View
    {
        return view('auth.password-change');
    }

    public function store(Request $request, ChangeOwnPassword $action): RedirectResponse
    {
        $dados = $request->validate([
            'current_password' => ['required', 'string', 'max:1024'],
            'password' => ['required', 'string', 'max:1024', 'confirmed', Password::min(12)],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $action->handle($user, $dados['current_password'], $dados['password'], $request->session()->getId());
        $request->session()->regenerate();

        return redirect()->route('painel')->with('status', 'Senha alterada.');
    }
}
