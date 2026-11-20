<?php

namespace App\Http\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;

/**
 * Destino depois do login e do desafio de MFA (D-37): sempre o painel. O endereco pretendido (a pagina aberta antes
 * de a sessao expirar, ou o retorno da senha recente) e descartado, para o login nao cair em Usuarios ou outra tela.
 */
final class RedirectToPanel implements LoginResponse, TwoFactorLoginResponse
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        /** @var Request $request */
        $request->session()->forget('url.intended');

        return $request->wantsJson() ? new JsonResponse('', 204) : redirect()->route('painel');
    }
}
