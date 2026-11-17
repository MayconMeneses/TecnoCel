<?php

namespace App\Support\Tenancy;

use Illuminate\Support\Facades\DB;

/**
 * Porta de entrada para a funcao SECURITY DEFINER resolve_store_by_phone_number_id (docs/database/07, secao 4):
 * antes de existir contexto de loja, devolve so o store_id da loja ativa dona do numero. Chamar so depois de validar
 * a assinatura do webhook. Nunca recebe nem devolve outro dado.
 */
class WebhookStoreLookup
{
    public function find(string $phoneNumberId): ?int
    {
        $linha = DB::selectOne('select app_private.resolve_store_by_phone_number_id(?) as store_id', [$phoneNumberId]);

        return $linha === null || $linha->store_id === null ? null : (int) $linha->store_id;
    }
}
