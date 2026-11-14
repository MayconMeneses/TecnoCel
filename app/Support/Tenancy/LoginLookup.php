<?php

namespace App\Support\Tenancy;

use Illuminate\Support\Facades\DB;

/**
 * Unica porta de entrada para a funcao SECURITY DEFINER de login (T-02, docs/database/07, secao 4): antes de
 * existir contexto de loja, devolve so user_id e store_id de usuario ativo em loja ativa. Nunca devolve hash.
 */
class LoginLookup
{
    /** @return array{user_id: int, store_id: int}|null */
    public function find(string $email): ?array
    {
        $linha = DB::selectOne('select user_id, store_id from app_private.find_login_by_email(?)', [$email]);
        if ($linha === null) {
            return null;
        }

        return ['user_id' => (int) $linha->user_id, 'store_id' => (int) $linha->store_id];
    }
}
