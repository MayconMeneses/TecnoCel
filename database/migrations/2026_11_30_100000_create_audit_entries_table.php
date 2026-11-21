<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-55: registro das alteracoes de cadastro que nao tinham historico (cliente, item do estoque e dados da loja): quem,
// quando, o que e quais campos mudaram. Somente insercao ate para o dono, RLS forcada. Sem FK para o registro alterado
// (o cliente pode ser apagado pela D-54); o que entra em "changes" e decidido pelo gravador (lista fixa por acao).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE audit_entries (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                user_id bigint NOT NULL,
                action varchar(60) NOT NULL,
                subject_type text NOT NULL,
                subject_id bigint NULL,
                subject_public_id uuid NULL,
                subject_label varchar(200) NULL,
                changes jsonb NOT NULL DEFAULT '{}'::jsonb,
                occurred_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT audit_entries_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT audit_entries_action_check CHECK (action ~ '^[a-z_]+$'),
                CONSTRAINT audit_entries_subject_check CHECK (subject_type IN ('customer', 'stock_item', 'store_settings')),
                CONSTRAINT audit_entries_changes_check CHECK (jsonb_typeof(changes) = 'object' AND octet_length(changes::text) <= 4000),
                CONSTRAINT audit_entries_user_fk FOREIGN KEY (store_id, user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX audit_entries_time_idx ON audit_entries (store_id, occurred_at DESC)');
        DB::statement('CREATE INDEX audit_entries_user_idx ON audit_entries (store_id, user_id, occurred_at DESC)');
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_audit_entries_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                RAISE EXCEPTION 'registro de auditoria e somente insercao';
            END $$
            SQL);
        DB::statement('CREATE TRIGGER audit_entries_immutable BEFORE UPDATE OR DELETE ON audit_entries FOR EACH ROW EXECUTE FUNCTION tg_audit_entries_immutable()');
        DB::statement('CREATE TRIGGER audit_entries_no_truncate BEFORE TRUNCATE ON audit_entries FOR EACH STATEMENT EXECUTE FUNCTION tg_audit_entries_immutable()');
        StoreRls::apply('audit_entries');
        DB::statement('GRANT SELECT, INSERT ON audit_entries TO tecnocel_app');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON audit_entries FROM tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS audit_entries');
        DB::statement('DROP FUNCTION IF EXISTS tg_audit_entries_immutable()');
    }
};
