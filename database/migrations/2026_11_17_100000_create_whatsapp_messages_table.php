<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// whatsapp_messages (P1): historico, status e idempotencia dos envios. docs/database/05-garantia-whatsapp.md.
// Criada no lote 4.3 porque o webhook de status precisa de onde gravar sent/delivered/read/failed (monotonico).
// follow_up_id (pos-venda) e o indice UNIQUE (store_id, follow_up_id) entram no lote 4.4, com customer_follow_ups.
// Sem DELETE para o app. Mensagem so progride: o webhook fora de ordem nunca regride o estado.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE whatsapp_messages (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                customer_id bigint NOT NULL,
                service_order_id bigint NULL,
                template_id bigint NOT NULL,
                kind text NOT NULL,
                to_phone varchar(20) NOT NULL,
                idempotency_key varchar(120) NOT NULL,
                status text NOT NULL DEFAULT 'pending',
                wamid varchar(100) NULL,
                attempts smallint NOT NULL DEFAULT 0,
                next_attempt_at timestamptz NULL,
                error_code varchar(40) NULL,
                error_message varchar(300) NULL,
                cancel_reason varchar(120) NULL,
                payload_vars jsonb NOT NULL DEFAULT '{}'::jsonb,
                sent_at timestamptz NULL,
                delivered_at timestamptz NULL,
                read_at timestamptz NULL,
                failed_at timestamptz NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT whatsapp_messages_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT whatsapp_messages_idempotency_unique UNIQUE (store_id, idempotency_key),
                CONSTRAINT whatsapp_messages_customer_fk FOREIGN KEY (store_id, customer_id) REFERENCES customers (store_id, id),
                CONSTRAINT whatsapp_messages_service_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT whatsapp_messages_template_fk FOREIGN KEY (store_id, template_id) REFERENCES whatsapp_templates (store_id, id),
                CONSTRAINT whatsapp_messages_kind_check CHECK (kind IN ('quote_ready', 'device_ready', 'after_sales')),
                CONSTRAINT whatsapp_messages_phone_check CHECK (to_phone ~ '^\+[0-9]{10,15}$'),
                CONSTRAINT whatsapp_messages_status_check CHECK (status IN ('pending', 'queued', 'sending', 'sent', 'delivered', 'read', 'failed', 'cancelled')),
                CONSTRAINT whatsapp_messages_attempts_check CHECK (attempts BETWEEN 0 AND 10),
                CONSTRAINT whatsapp_messages_payload_check CHECK (jsonb_typeof(payload_vars) = 'object' AND octet_length(payload_vars::text) <= 2000),
                CONSTRAINT whatsapp_messages_cancel_check CHECK (status <> 'cancelled' OR cancel_reason IS NOT NULL),
                CONSTRAINT whatsapp_messages_wamid_check CHECK (status NOT IN ('sent', 'delivered', 'read') OR wamid IS NOT NULL),
                CONSTRAINT whatsapp_messages_failed_check CHECK (status <> 'failed' OR failed_at IS NOT NULL)
            )
            SQL);
        DB::statement('CREATE UNIQUE INDEX whatsapp_messages_wamid_unique ON whatsapp_messages (wamid) WHERE wamid IS NOT NULL');
        DB::statement("CREATE INDEX whatsapp_messages_due_idx ON whatsapp_messages (store_id, next_attempt_at) WHERE status IN ('pending', 'queued')");
        DB::statement('CREATE INDEX whatsapp_messages_customer_idx ON whatsapp_messages (store_id, customer_id, created_at DESC)');
        DB::statement('CREATE INDEX whatsapp_messages_service_order_idx ON whatsapp_messages (store_id, service_order_id)');

        StoreRls::apply('whatsapp_messages');

        DB::statement('GRANT SELECT, INSERT, UPDATE ON whatsapp_messages TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS whatsapp_messages');
    }
};
