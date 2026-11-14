<?php

namespace App\Http\Middleware;

use App\Domain\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Senha temporaria (D-13): ate trocar a senha, so a tela de troca e o logout ficam acessiveis. */
final class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && $user->password_must_change) {
            return redirect()->route('senha.trocar');
        }

        return $next($request);
    }
}
