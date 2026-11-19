<?php

namespace App\Support\Tenancy;

use Illuminate\Support\Facades\DB;

/**
 * Porta de entrada para a funcao SECURITY DEFINER list_active_store_ids (docs/database/07, secao 4): o agendador
 * despacha um job por loja ativa, e cada job abre o proprio contexto. Devolve so os ids; nenhum dado de loja.
 */
class ActiveStores
{
    /** @return list<int> */
    public function ids(): array
    {
        return array_map(fn (object $l): int => (int) $l->id, DB::select('select id from app_private.list_active_store_ids() as id'));
    }
}
