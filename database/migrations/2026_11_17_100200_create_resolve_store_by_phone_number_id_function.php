<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Funcao SECURITY DEFINER (2 de 3 do limite; as outras: find_login_by_email e list_active_store_ids).
// docs/database/07-papeis-rls-funcoes.md, secao 4. Usada pelo webhook, SO depois de validar a assinatura.
// Dono: tecnocel_owner (o papel tecnocel_lookup nao existe no banco provisionado; mesmo desvio da T-06).
// Sob FORCE ROW LEVEL SECURITY o dono tambem e filtrado: politica lookup_read so para o dono, so SELECT.
// search_path fixo, sem EXECUTE publico, EXECUTE so ao tecnocel_app, retorno minimo (store_id) e so loja ativa.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE POLICY lookup_read ON whatsapp_accounts FOR SELECT TO tecnocel_owner USING (true)');
        DB::statement(<<<'SQL'
            CREATE FUNCTION app_private.resolve_store_by_phone_number_id(p_id text) RETURNS bigint
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $$
                SELECT a.store_id FROM public.whatsapp_accounts a
                JOIN public.stores s ON s.id = a.store_id
                WHERE a.phone_number_id = p_id AND s.status = 'active'
            $$
            SQL);
        DB::statement('REVOKE ALL ON FUNCTION app_private.resolve_store_by_phone_number_id(text) FROM PUBLIC');
        DB::statement('GRANT EXECUTE ON FUNCTION app_private.resolve_store_by_phone_number_id(text) TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP FUNCTION IF EXISTS app_private.resolve_store_by_phone_number_id(text)');
        DB::statement('DROP POLICY IF EXISTS lookup_read ON whatsapp_accounts');
    }
};
