<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Fortify\Fortify;

/**
 * Tela de cadastro do TOTP. As acoes (ativar, confirmar, desativar, novos codigos) sao as rotas do Fortify,
 * protegidas por senha recente. Os codigos de recuperacao so aparecem logo apos confirmar ou gerar de novo.
 */
final class TwoFactorSetupController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $pendente = $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null;
        $mostrarCodigos = in_array($request->session()->get('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true);

        return view('auth.two-factor-setup', [
            'ativo' => $user->hasConfirmedTwoFactor(),
            'obrigatorio' => $user->requiresMfa() && ! $user->hasConfirmedTwoFactor(),
            'pendente' => $pendente,
            'qr' => $pendente ? 'data:image/svg+xml;base64,'.base64_encode($user->twoFactorQrCodeSvg()) : null,
            'chave' => $pendente ? Fortify::currentEncrypter()->decrypt((string) $user->two_factor_secret) : null,
            'codigos' => $mostrarCodigos && $user->hasConfirmedTwoFactor() ? $user->recoveryCodes() : [],
        ]);
    }
}
