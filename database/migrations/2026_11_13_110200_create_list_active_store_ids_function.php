<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Funcao SECURITY DEFINER 3/3 (scheduler: um job por loja ativa). docs/database/07-papeis-rls-funcoes.md, secao 4.
// Dono: tecnocel_owner (o papel tecnocel_lookup do documento nao existe no banco provisionado e so e
// necessario para ler tabelas com RLS; stores nao tem RLS). search_path fixo, sem EXECUTE publico.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS app_private');
        DB::statement('REVOKE ALL ON SCHEMA app_private FROM PUBLIC');
        DB::statement('GRANT USAGE ON SCHEMA app_private TO tecnocel_app');
        DB::statement(<<<'SQL'
            CREATE FUNCTION app_private.list_active_store_ids() RETURNS SETOF bigint
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $$ SELECT id FROM public.stores WHERE status = 'active' ORDER BY id $$
            SQL);
        DB::statement('REVOKE ALL ON FUNCTION app_private.list_active_store_ids() FROM PUBLIC');
        DB::statement('GRANT EXECUTE ON FUNCTION app_private.list_active_store_ids() TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP FUNCTION IF EXISTS app_private.list_active_store_ids()');
        DB::statement('DROP SCHEMA IF EXISTS app_private');
    }
};
