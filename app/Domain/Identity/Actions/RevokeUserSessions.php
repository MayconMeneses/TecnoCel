<?php

namespace App\Domain\Identity\Actions;

use Illuminate\Support\Facades\DB;

/** Derruba todas as sessoes do usuario (mudanca de papel, desativacao, redefinicoes). */
class RevokeUserSessions
{
    public function handle(int $userId): void
    {
        DB::table('sessions')->where('user_id', $userId)->delete();
    }
}
