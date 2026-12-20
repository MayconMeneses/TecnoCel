<?php

namespace App\Http\Middleware;

use App\Domain\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * MFA por permissao efetiva (D-13, PERMISSIONS_MATRIX secao 3): quem tem permissao administrativa e ainda nao
 * confirmou o TOTP so alcanca o cadastro do TOTP (e as acoes do Fortify), a troca de senha e o logout.
 * Roda no grupo web, depois do contexto de loja, para valer tambem para as chamadas do Livewire.
 */
final class EnsureMfaForAdmins
{
    /** D-87: loja/logo e so a imagem da barra do topo, que aparece tambem na tela do cadastro do TOTP. */
    private const ALLOWED = ['conta/seguranca', 'user/*', 'senha/trocar', 'logout', 'csp-report', 'loja/logo'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->requiresMfa() || $user->hasConfirmedTwoFactor() || $request->is(self::ALLOWED)) {
            return $next($request);
        }
        if ($request->expectsJson()) {
            abort(403, 'Cadastre a verificação em duas etapas para continuar.');
        }

        return redirect()->route('conta.seguranca');
    }
}
