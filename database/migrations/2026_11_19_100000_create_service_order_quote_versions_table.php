<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// service_order_quote_versions (P1 + congelamento): versao do orcamento da OS (secao 13, OS-012, OS-013, DB-009).
// docs/database/04-orcamentos-financeiro.md. Dinheiro NUMERIC(14,2) (D-20). O gatilho de congelamento nasce na
// migration 2026_11_19_100200. Os campos de decisao ja existem para o lote 2.6 (aprovar e recusar); o lote 2.5 so
// cria rascunho, envia, revisa. Sem DELETE para o app: versao enviada nunca e apagada.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE service_order_quote_versions (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                number integer NOT NULL,
                status text NOT NULL DEFAULT 'draft',
                subtotal_amount numeric(14,2) NOT NULL DEFAULT 0,
                discount_amount numeric(14,2) NOT NULL DEFAULT 0,
                total_amount numeric(14,2) NOT NULL DEFAULT 0,
                notes varchar(1000) NULL,
                created_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                sent_at timestamptz NULL,
                sent_by_user_id bigint NULL,
                decision text NULL,
                decided_at timestamptz NULL,
                decided_by_user_id bigint NULL,
                decision_channel text NULL,
                approved_by_name varchar(120) NULL,
                CONSTRAINT quote_versions_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT quote_versions_number_unique UNIQUE (store_id, service_order_id, number),
                CONSTRAINT quote_versions_number_check CHECK (number >= 1),
                CONSTRAINT quote_versions_status_check CHECK (status IN ('draft', 'sent', 'approved', 'refused', 'superseded')),
                CONSTRAINT quote_versions_subtotal_check CHECK (subtotal_amount >= 0),
                CONSTRAINT quote_versions_discount_check CHECK (discount_amount >= 0 AND discount_amount <= subtotal_amount),
                CONSTRAINT quote_versions_total_check CHECK (total_amount = subtotal_amount - discount_amount),
                CONSTRAINT quote_versions_decision_check CHECK (decision IS NULL OR decision IN ('approved', 'refused')),
                CONSTRAINT quote_versions_channel_check CHECK (decision_channel IS NULL OR decision_channel IN ('in_person', 'phone', 'whatsapp')),
                CONSTRAINT ck_quote_sent CHECK (status = 'draft' OR (sent_at IS NOT NULL AND sent_by_user_id IS NOT NULL)),
                CONSTRAINT ck_quote_draft_clean CHECK (status <> 'draft' OR (sent_at IS NULL AND decision IS NULL AND decided_at IS NULL)),
                CONSTRAINT ck_approval CHECK (decision IS DISTINCT FROM 'approved' OR (decided_at IS NOT NULL AND decided_by_user_id IS NOT NULL AND decision_channel IS NOT NULL AND approved_by_name IS NOT NULL)),
                CONSTRAINT ck_refusal CHECK (decision IS DISTINCT FROM 'refused' OR (decided_at IS NOT NULL AND decided_by_user_id IS NOT NULL AND decision_channel IS NULL AND approved_by_name IS NULL)),
                CONSTRAINT ck_status_decision CHECK ((status <> 'approved' OR decision = 'approved') AND (status <> 'refused' OR decision = 'refused')),
                CONSTRAINT quote_versions_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT quote_versions_created_by_fk FOREIGN KEY (store_id, created_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT quote_versions_sent_by_fk FOREIGN KEY (store_id, sent_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT quote_versions_decided_by_fk FOREIGN KEY (store_id, decided_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        // Uma versao aberta (rascunho ou enviada) por OS e uma aprovada vigente por OS.
        DB::statement("CREATE UNIQUE INDEX quote_versions_one_open ON service_order_quote_versions (store_id, service_order_id) WHERE status IN ('draft', 'sent')");
        DB::statement("CREATE UNIQUE INDEX quote_versions_one_approved ON service_order_quote_versions (store_id, service_order_id) WHERE status = 'approved'");
        DB::statement('CREATE INDEX quote_versions_decided_idx ON service_order_quote_versions (store_id, decided_at) WHERE decided_at IS NOT NULL');

        StoreRls::apply('service_order_quote_versions');

        DB::statement('GRANT SELECT, INSERT, UPDATE ON service_order_quote_versions TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS service_order_quote_versions');
    }
};
