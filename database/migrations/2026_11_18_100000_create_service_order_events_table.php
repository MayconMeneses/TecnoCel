<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// service_order_events (P2, somente insercao): historico de negocio da OS (DB-008, OS-009, OS-010).
// docs/database/03-ordens-servico.md. Imutavel por tres camadas: sem UPDATE/DELETE/TRUNCATE para tecnocel_app,
// gatilho tg_block_mutation (vale ate para o dono) e RLS ENABLE+FORCE. Correcao = novo evento.
// A coluna action guarda o nome da matriz de transicoes (iniciar_diagnostico, cancelar, ...), igual a constante PHP.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE service_order_events (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                type text NOT NULL,
                action varchar(40) NULL,
                from_status text NULL,
                to_status text NULL,
                actor_user_id bigint NULL,
                occurred_at timestamptz NOT NULL DEFAULT now(),
                reason varchar(500) NULL,
                payload jsonb NOT NULL DEFAULT '{}'::jsonb,
                request_key varchar(64) NULL,
                CONSTRAINT service_order_events_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT service_order_events_type_check CHECK (type IN ('created', 'assigned', 'status_changed', 'diagnosis_saved', 'quote_sent', 'quote_approved', 'quote_refused', 'quote_revised', 'payment_recorded', 'refund_recorded', 'adjustment_recorded', 'cost_recorded', 'cost_voided', 'delivered', 'attachment_added', 'attachment_removed', 'warranty_claim_opened')),
                CONSTRAINT service_order_events_from_status_check CHECK (from_status IS NULL OR from_status IN ('recebido', 'em_diagnostico', 'aguardando_aprovacao', 'aguardando_peca', 'em_conserto', 'pronto_para_retirada', 'entregue', 'cancelado')),
                CONSTRAINT service_order_events_to_status_check CHECK (to_status IS NULL OR to_status IN ('recebido', 'em_diagnostico', 'aguardando_aprovacao', 'aguardando_peca', 'em_conserto', 'pronto_para_retirada', 'entregue', 'cancelado')),
                CONSTRAINT service_order_events_payload_check CHECK (jsonb_typeof(payload) = 'object' AND octet_length(payload::text) <= 4000),
                CONSTRAINT service_order_events_transition_check CHECK (type <> 'status_changed' OR (from_status IS NOT NULL AND to_status IS NOT NULL AND action IS NOT NULL)),
                CONSTRAINT service_order_events_actor_check CHECK (actor_user_id IS NOT NULL OR type = 'warranty_claim_opened' OR jsonb_exists(payload, 'system')),
                CONSTRAINT service_order_events_reason_check CHECK (action IS NULL OR action NOT IN ('cancelar', 'devolver_sem_conserto', 'voltar_para_conserto', 'peca_faltante', 'novo_defeito') OR (reason IS NOT NULL AND char_length(trim(reason)) >= 1)),
                CONSTRAINT service_order_events_request_key_check CHECK (request_key IS NULL OR request_key ~ '^[A-Za-z0-9]{16,64}$'),
                CONSTRAINT service_order_events_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT service_order_events_actor_fk FOREIGN KEY (store_id, actor_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX service_order_events_timeline_idx ON service_order_events (store_id, service_order_id, occurred_at, id)');
        // Idempotencia do formulario: a mesma chave na mesma OS so entra uma vez; o motor devolve o resultado ja gravado.
        DB::statement('CREATE UNIQUE INDEX service_order_events_request_key_unique ON service_order_events (store_id, service_order_id, request_key) WHERE request_key IS NOT NULL');
        // Contagens por data do evento (recebidas, entregues, canceladas): todo evento de transicao carrega to_status.
        DB::statement('CREATE INDEX service_order_events_to_status_idx ON service_order_events (store_id, to_status, occurred_at) WHERE to_status IS NOT NULL');

        StoreRls::apply('service_order_events');

        // tg_block_mutation nasce na migration de security_events (generica para as tabelas somente insercao).
        DB::statement('CREATE TRIGGER service_order_events_block_row BEFORE UPDATE OR DELETE ON service_order_events FOR EACH ROW EXECUTE FUNCTION tg_block_mutation()');
        DB::statement('CREATE TRIGGER service_order_events_block_truncate BEFORE TRUNCATE ON service_order_events FOR EACH STATEMENT EXECUTE FUNCTION tg_block_mutation()');

        DB::statement('GRANT SELECT, INSERT ON service_order_events TO tecnocel_app');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON service_order_events FROM tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS service_order_events');
    }
};
