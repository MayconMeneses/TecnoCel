<?php

namespace App\Domain\Identity;

/** Senha confirmada recentemente (REAUTH, PERMISSIONS_MATRIX secao 3): mesma marca de tempo da rota password.confirm. */
final class RecentPasswordConfirmation
{
    public static function isFresh(): bool
    {
        $em = session('auth.password_confirmed_at');

        return is_int($em) && (time() - $em) <= (int) config('auth.password_timeout');
    }
}
