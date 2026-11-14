<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// security_events (P4 + P2): log de seguranca somente insercao. docs/database/06-seguranca-plataforma.md.
// user_id ainda sem FK composta (store_id, user_id): a tabela users nasce no lote 1.4, que adiciona a FK.
// Sem FK para stores: o evento deve poder existir sem a linha da loja e nao ha DELETE em stores.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE security_events (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NULL,
                user_id bigint NULL,
                type varchar(60) NOT NULL,
                severity text NOT NULL DEFAULT 'info',
                ip inet NULL,
                user_agent varchar(200) NULL,
                context jsonb NOT NULL DEFAULT '{}'::jsonb,
                occurred_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT security_events_type_check CHECK (type ~ '^[a-z_.]+$'),
                CONSTRAINT security_events_severity_check CHECK (severity IN ('info', 'warning', 'critical')),
                CONSTRAINT security_events_context_check CHECK (jsonb_typeof(context) = 'object' AND octet_length(context::text) <= 4000)
            )
            SQL);
        DB::statement('CREATE INDEX security_events_store_time_idx ON security_events (store_id, occurred_at DESC)');
        DB::statement('CREATE INDEX security_events_store_type_time_idx ON security_events (store_id, type, occurred_at DESC)');
        DB::statement('CREATE INDEX security_events_occurred_at_idx ON security_events (occurred_at)');

        StoreRls::apply('security_events', nullableStoreId: true);

        // P2: gatilho generico, reaproveitado pelas demais tabelas somente insercao.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_block_mutation() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                RAISE EXCEPTION 'tabela % e somente insercao (% bloqueado)', TG_TABLE_NAME, TG_OP USING ERRCODE = 'restrict_violation';
            END $$
            SQL);
        DB::statement('CREATE TRIGGER security_events_block_row BEFORE UPDATE OR DELETE ON security_events FOR EACH ROW EXECUTE FUNCTION tg_block_mutation()');
        DB::statement('CREATE TRIGGER security_events_block_truncate BEFORE TRUNCATE ON security_events FOR EACH STATEMENT EXECUTE FUNCTION tg_block_mutation()');

        DB::statement('GRANT SELECT, INSERT ON security_events TO tecnocel_app');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON security_events FROM tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS security_events');
        DB::statement('DROP FUNCTION IF EXISTS tg_block_mutation()');
    }
};
