<?php

namespace App\Support\Tenancy;

use Illuminate\Support\Facades\DB;

/**
 * Unica porta de entrada para a funcao SECURITY DEFINER de login (T-02, docs/database/07, secao 4): antes de
 * existir contexto de loja, devolve so user_id e store_id de usuario ativo em loja ativa. Nunca devolve hash.
 */
class LoginLookup
{
    /** @return list<array{user_id: int, store_id: int}> uma conta por loja; mais de uma so com liberacao do Master (D-96) */
    public function find(string $email): array
    {
        return array_map(
            fn (object $linha): array => ['user_id' => (int) $linha->user_id, 'store_id' => (int) $linha->store_id],
            array_values(DB::select('select user_id, store_id from app_private.find_login_by_email(?)', [$email])),
        );
    }
}
