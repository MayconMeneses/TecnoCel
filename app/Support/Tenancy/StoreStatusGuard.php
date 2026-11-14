<?php

namespace App\Support\Tenancy;

use Illuminate\Support\Facades\DB;

/**
 * Efeito da suspensao (D-13): loja suspensa ou inexistente nao recebe contexto, nem em requisicao nem em job.
 * Le so stores (P3, sem RLS), com o papel da aplicacao, antes de abrir o contexto.
 */
class StoreStatusGuard
{
    public function isActive(int $storeId): bool
    {
        return DB::table('stores')->where('id', $storeId)->value('status') === 'active';
    }
}
