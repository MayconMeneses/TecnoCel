<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// whatsapp_webhook_events (P4): deduplicacao e reprocessamento dos webhooks (SEC-M06, DB-010).
// So guarda evento com assinatura valida; assinatura invalida vai para security_events, sem corpo.
// store_id nulo = evento orfao (numero desconhecido): inserido sem RETURNING (RLS, nota do schema).
// O app so atualiza processed_at, attempts e error (GRANT por coluna) e nao apaga (retencao: papel owner, G-16).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE whatsapp_webhook_events (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NULL REFERENCES stores (id),
                dedup_key varchar(64) NOT NULL,
                phone_number_id varchar(40) NOT NULL,
                event_type text NOT NULL,
                payload jsonb NOT NULL,
                received_at timestamptz NOT NULL DEFAULT now(),
                processed_at timestamptz NULL,
                attempts smallint NOT NULL DEFAULT 0,
                error varchar(300) NULL,
                CONSTRAINT whatsapp_webhook_events_dedup_unique UNIQUE (dedup_key),
                CONSTRAINT whatsapp_webhook_events_type_check CHECK (event_type IN ('status', 'message', 'other')),
                CONSTRAINT whatsapp_webhook_events_payload_check CHECK (octet_length(payload::text) <= 65536),
                CONSTRAINT whatsapp_webhook_events_dedup_check CHECK (dedup_key ~ '^[0-9a-f]{64}$'),
                CONSTRAINT whatsapp_webhook_events_attempts_check CHECK (attempts >= 0)
            )
            SQL);
        DB::statement('CREATE INDEX whatsapp_webhook_events_pending_idx ON whatsapp_webhook_events (store_id, received_at) WHERE processed_at IS NULL');

        StoreRls::apply('whatsapp_webhook_events', nullableStoreId: true);

        DB::statement('GRANT SELECT, INSERT ON whatsapp_webhook_events TO tecnocel_app');
        DB::statement('GRANT UPDATE (processed_at, attempts, error) ON whatsapp_webhook_events TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS whatsapp_webhook_events');
    }
};
