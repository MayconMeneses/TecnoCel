<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Lote 4.1 (REQ-034, OS-022, SEC-030, LGPD): docs/database/02-clientes-comunicacao.md.
// - communication_consents (P2, somente insercao): o estado atual e a linha mais recente por cliente, canal e finalidade;
//   revogar e inserir "revoked". Imutavel por REVOKE e tg_block_mutation (funcao generica, nao recriada aqui).
// - customer_follow_ups (P1): tarefa de pos-venda criada na entrega; uma por OS e tipo.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE communication_consents (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                customer_id bigint NOT NULL,
                channel text NOT NULL,
                purpose text NOT NULL,
                status text NOT NULL,
                source text NOT NULL,
                consent_text_version varchar(40) NULL,
                recorded_by_user_id bigint NULL,
                occurred_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT communication_consents_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT communication_consents_channel_check CHECK (channel IN ('whatsapp')),
                CONSTRAINT communication_consents_purpose_check CHECK (purpose IN ('os_updates', 'after_sales')),
                CONSTRAINT communication_consents_status_check CHECK (status IN ('granted', 'revoked')),
                CONSTRAINT communication_consents_source_check CHECK (source IN ('counter', 'signed_form', 'customer_message', 'system')),
                CONSTRAINT communication_consents_text_check CHECK (status <> 'granted' OR (consent_text_version IS NOT NULL AND char_length(trim(consent_text_version)) >= 1)),
                CONSTRAINT communication_consents_author_check CHECK (source IN ('customer_message', 'system') OR recorded_by_user_id IS NOT NULL),
                CONSTRAINT communication_consents_customer_fk FOREIGN KEY (store_id, customer_id) REFERENCES customers (store_id, id),
                CONSTRAINT communication_consents_author_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX communication_consents_current_idx ON communication_consents (store_id, customer_id, channel, purpose, occurred_at DESC, id DESC)');
        DB::statement('CREATE TRIGGER communication_consents_block_row BEFORE UPDATE OR DELETE ON communication_consents FOR EACH ROW EXECUTE FUNCTION tg_block_mutation()');
        DB::statement('CREATE TRIGGER communication_consents_block_truncate BEFORE TRUNCATE ON communication_consents FOR EACH STATEMENT EXECUTE FUNCTION tg_block_mutation()');
        StoreRls::apply('communication_consents');
        DB::statement('GRANT SELECT, INSERT ON communication_consents TO tecnocel_app');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON communication_consents FROM tecnocel_app');

        DB::statement(<<<'SQL'
            CREATE TABLE customer_follow_ups (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                customer_id bigint NOT NULL,
                service_order_id bigint NOT NULL,
                kind text NOT NULL,
                due_at timestamptz NOT NULL,
                status text NOT NULL DEFAULT 'pending',
                cancel_reason varchar(120) NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT customer_follow_ups_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT customer_follow_ups_order_kind_unique UNIQUE (store_id, service_order_id, kind),
                CONSTRAINT customer_follow_ups_kind_check CHECK (kind IN ('after_sales_7d')),
                CONSTRAINT customer_follow_ups_status_check CHECK (status IN ('pending', 'processing', 'sent', 'cancelled')),
                CONSTRAINT customer_follow_ups_cancel_check CHECK ((status = 'cancelled') = (cancel_reason IS NOT NULL AND char_length(trim(cancel_reason)) >= 3)),
                CONSTRAINT customer_follow_ups_customer_fk FOREIGN KEY (store_id, customer_id) REFERENCES customers (store_id, id),
                CONSTRAINT customer_follow_ups_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id)
            )
            SQL);
        DB::statement("CREATE INDEX customer_follow_ups_due_idx ON customer_follow_ups (store_id, due_at) WHERE status = 'pending'");
        DB::statement('CREATE INDEX customer_follow_ups_customer_idx ON customer_follow_ups (store_id, customer_id)');
        StoreRls::apply('customer_follow_ups');
        DB::statement('GRANT SELECT, INSERT, UPDATE ON customer_follow_ups TO tecnocel_app');
        DB::statement('REVOKE DELETE, TRUNCATE ON customer_follow_ups FROM tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS customer_follow_ups');
        DB::statement('DROP TABLE IF EXISTS communication_consents');
    }
};
