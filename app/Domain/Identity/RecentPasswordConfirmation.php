<?php

namespace App\Domain\Identity;

use App\Domain\Identity\Models\User;
use App\Domain\SupportMode\SupportAccess;

/**
 * Senha confirmada recentemente (REAUTH, PERMISSIONS_MATRIX secao 3): mesma marca de tempo da rota password.confirm.
 * O usuario Suporte nao tem senha: para ele vale so a escrita desta requisicao aceita pelo logWrite do Master, que exigiu
 * o segundo passo e o motivo da alteracao (D-83, T-21).
 */
final class RecentPasswordConfirmation
{
    public static function isFresh(): bool
    {
        $user = auth()->user();
        if ($user instanceof User && $user->isSupport()) {
            return app(SupportAccess::class)->writeLogged();
        }
        $em = session('auth.password_confirmed_at');

        return is_int($em) && (time() - $em) <= (int) config('auth.password_timeout');
    }
}
