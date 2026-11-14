<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\SetStoreContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Roda antes de SetStoreContext. Na tela de login de quem nao esta autenticado: esquece a loja e o desafio de MFA
 * pendentes de uma tentativa anterior (o login nao pode comecar dentro do contexto de outra loja). Remove o
 * parametro "remember": cookie de lembrar-me esta desligado na v1 (docs/database/01).
 */
final class PrepareLoginRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('login') && $request->hasSession()) {
            $session = $request->session();
            $autenticado = $session->has(auth()->guard()->getName());
            if (! $autenticado) {
                $session->forget([SetStoreContext::SESSION_KEY, 'login.id', 'login.remember']);
            }
            if ($request->isMethod('POST')) {
                $request->request->remove('remember');
            }
        }
        if ($request->is('two-factor-challenge') && $request->isMethod('POST')) {
            $request->request->remove('remember');
        }

        return $next($request);
    }
}
