<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-95 (T-23): apaga de vez uma loja criada pelo Master. Quarta funcao SECURITY DEFINER, so para o tecnocel_platform:
// nenhum papel da aplicacao ganha DELETE nem desliga gatilho. So alcanca loja com ligacao (platform_store_links); a
// loja de apresentacao, sem ligacao, nao tem como ser apagada por aqui. Tudo na transacao de quem chama: ou some
// inteira ou nada muda.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('GRANT USAGE ON SCHEMA app_private TO tecnocel_platform');
        DB::statement(<<<'SQL'
            CREATE FUNCTION app_private.delete_linked_store(p_client_id bigint, p_store_id bigint) RETURNS void
            LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp SET lock_timeout = '8s'
            AS $$
            DECLARE
                v_store bigint := p_store_id;
                v_pending text[];
                v_blocked text[];
                v_table text;
                v_triggers text[][];
                v_i int;
            BEGIN
                IF p_client_id IS NULL OR p_store_id IS NULL THEN
                    RAISE EXCEPTION 'exclusao da loja: cliente e loja sao obrigatorios';
                END IF;
                -- A RLS forcada vale tambem para o dono: o contexto limita tudo a esta loja, alem do WHERE.
                PERFORM set_config('app.store_id', v_store::text, true);
                PERFORM 1 FROM public.platform_store_links WHERE store_id = v_store AND client_id = p_client_id FOR UPDATE;
                IF NOT FOUND THEN
                    RAISE EXCEPTION 'exclusao da loja: a loja nao pertence a este cliente do Master';
                END IF;
                PERFORM 1 FROM public.stores WHERE id = v_store FOR UPDATE;

                SELECT array_agg(c.relname::text ORDER BY c.relname) INTO v_pending
                FROM pg_class c JOIN pg_attribute a ON a.attrelid = c.oid AND a.attname = 'store_id' AND NOT a.attisdropped
                WHERE c.relnamespace = 'public'::regnamespace AND c.relkind = 'r';

                -- Os gatilhos de imutabilidade ficam desligados so dentro desta transacao, com a tabela travada.
                SELECT array_agg(ARRAY[c.relname::text, t.tgname::text]) INTO v_triggers
                FROM pg_trigger t JOIN pg_class c ON c.oid = t.tgrelid
                WHERE c.relnamespace = 'public'::regnamespace AND NOT t.tgisinternal AND t.tgenabled = 'O' AND c.relname = ANY (v_pending);
                FOR v_i IN 1 .. coalesce(array_length(v_triggers, 1), 0) LOOP
                    EXECUTE format('ALTER TABLE public.%I DISABLE TRIGGER %I', v_triggers[v_i][1], v_triggers[v_i][2]);
                END LOOP;

                DELETE FROM public.sessions s USING public.users u WHERE u.store_id = v_store AND u.id = s.user_id;

                -- Filhos antes dos pais sem lista fixa: a tabela presa por chave estrangeira volta na passada seguinte.
                WHILE coalesce(array_length(v_pending, 1), 0) > 0 LOOP
                    v_blocked := '{}';
                    FOREACH v_table IN ARRAY v_pending LOOP
                        BEGIN
                            EXECUTE format('DELETE FROM public.%I WHERE store_id = $1', v_table) USING v_store;
                        EXCEPTION WHEN foreign_key_violation THEN
                            v_blocked := v_blocked || v_table;
                        END;
                    END LOOP;
                    IF array_length(v_blocked, 1) = array_length(v_pending, 1) THEN
                        RAISE EXCEPTION 'exclusao da loja parada: tabelas presas por chave estrangeira (%)', array_to_string(v_blocked, ', ');
                    END IF;
                    v_pending := v_blocked;
                END LOOP;
                DELETE FROM public.stores WHERE id = v_store;

                FOR v_i IN 1 .. coalesce(array_length(v_triggers, 1), 0) LOOP
                    EXECUTE format('ALTER TABLE public.%I ENABLE TRIGGER %I', v_triggers[v_i][1], v_triggers[v_i][2]);
                END LOOP;
                PERFORM set_config('app.store_id', '', true);
            END
            $$
            SQL);
        DB::statement('REVOKE ALL ON FUNCTION app_private.delete_linked_store(bigint, bigint) FROM PUBLIC');
        DB::statement('GRANT EXECUTE ON FUNCTION app_private.delete_linked_store(bigint, bigint) TO tecnocel_platform');
    }

    public function down(): void
    {
        DB::statement('DROP FUNCTION IF EXISTS app_private.delete_linked_store(bigint, bigint)');
        DB::statement('REVOKE USAGE ON SCHEMA app_private FROM tecnocel_platform');
    }
};
