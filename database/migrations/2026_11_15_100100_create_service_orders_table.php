<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// service_orders (P1): uma OS por aparelho (secao 11, OS-002). docs/database/03-ordens-servico.md.
// Lote 2.1 cria a tabela inteira conforme o schema, com os CHECKs de consistencia; a LOGICA de transicao
// (motor, eventos, version por gatilho) e do lote 2.2. Senha ou padrao do aparelho nunca existem aqui (D-06):
// so o indicador lock_access_status. Sem DELETE para o app (OS entregue e imutavel, D-21).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE service_orders (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                public_id uuid NOT NULL DEFAULT gen_random_uuid(),
                number bigint NOT NULL,
                kind text NOT NULL DEFAULT 'standard',
                origin_service_order_id bigint NULL,
                creation_key varchar(64) NOT NULL,
                customer_id bigint NOT NULL,
                device_brand varchar(60) NOT NULL,
                device_model varchar(80) NOT NULL,
                device_imei varchar(15) NULL,
                device_color varchar(40) NULL,
                physical_condition varchar(1000) NULL,
                accessories varchar(500) NULL,
                lock_access_status text NOT NULL DEFAULT 'not_informed',
                reported_defect varchar(1000) NOT NULL,
                diagnosis varchar(2000) NULL,
                planned_service varchar(1000) NULL,
                service_performed varchar(2000) NULL,
                status text NOT NULL DEFAULT 'recebido',
                outcome text NULL,
                assigned_technician_id bigint NULL,
                received_by_user_id bigint NOT NULL,
                received_at timestamptz NOT NULL DEFAULT now(),
                expected_at timestamptz NULL,
                completed_at timestamptz NULL,
                made_available_at timestamptz NULL,
                delivered_at timestamptz NULL,
                delivered_to_name varchar(120) NULL,
                delivered_by_user_id bigint NULL,
                charged_base_amount numeric(14,2) NULL,
                version integer NOT NULL DEFAULT 1,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT service_orders_public_id_unique UNIQUE (public_id),
                CONSTRAINT service_orders_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT service_orders_store_number_unique UNIQUE (store_id, number),
                CONSTRAINT service_orders_store_creation_key_unique UNIQUE (store_id, creation_key),
                CONSTRAINT service_orders_number_check CHECK (number >= 1),
                CONSTRAINT service_orders_kind_check CHECK (kind IN ('standard', 'warranty_return')),
                CONSTRAINT service_orders_imei_check CHECK (device_imei IS NULL OR device_imei ~ '^[0-9]{15}$'),
                CONSTRAINT service_orders_brand_check CHECK (char_length(trim(device_brand)) >= 1),
                CONSTRAINT service_orders_model_check CHECK (char_length(trim(device_model)) >= 1),
                CONSTRAINT service_orders_defect_check CHECK (char_length(trim(reported_defect)) >= 1),
                CONSTRAINT service_orders_lock_access_check CHECK (lock_access_status IN ('not_informed', 'unlocked_by_customer', 'informed_by_customer')),
                CONSTRAINT service_orders_status_check CHECK (status IN ('recebido', 'em_diagnostico', 'aguardando_aprovacao', 'aguardando_peca', 'em_conserto', 'pronto_para_retirada', 'entregue', 'cancelado')),
                CONSTRAINT service_orders_outcome_check CHECK (outcome IS NULL OR outcome IN ('repaired', 'not_repaired')),
                CONSTRAINT service_orders_expected_check CHECK (expected_at IS NULL OR expected_at >= received_at),
                CONSTRAINT service_orders_charged_check CHECK (charged_base_amount IS NULL OR charged_base_amount >= 0),
                CONSTRAINT service_orders_version_check CHECK (version >= 1),
                CONSTRAINT ck_status_outcome CHECK ((status IN ('pronto_para_retirada', 'entregue')) = (outcome IS NOT NULL)),
                CONSTRAINT ck_repaired_completed CHECK (outcome IS DISTINCT FROM 'repaired' OR completed_at IS NOT NULL),
                CONSTRAINT ck_ready CHECK (status NOT IN ('pronto_para_retirada', 'entregue') OR made_available_at IS NOT NULL),
                CONSTRAINT ck_delivered CHECK ((status = 'entregue') = (delivered_at IS NOT NULL AND delivered_to_name IS NOT NULL AND delivered_by_user_id IS NOT NULL AND charged_base_amount IS NOT NULL)),
                CONSTRAINT ck_not_repaired_free CHECK (outcome IS DISTINCT FROM 'not_repaired' OR charged_base_amount IS NULL OR charged_base_amount = 0),
                CONSTRAINT ck_kind_origin CHECK ((kind = 'warranty_return') = (origin_service_order_id IS NOT NULL) AND origin_service_order_id IS DISTINCT FROM id),
                CONSTRAINT ck_technician CHECK (status NOT IN ('em_diagnostico', 'aguardando_aprovacao', 'aguardando_peca', 'em_conserto') OR assigned_technician_id IS NOT NULL),
                CONSTRAINT service_orders_customer_fk FOREIGN KEY (store_id, customer_id) REFERENCES customers (store_id, id),
                CONSTRAINT service_orders_origin_fk FOREIGN KEY (store_id, origin_service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT service_orders_technician_fk FOREIGN KEY (store_id, assigned_technician_id) REFERENCES users (store_id, id),
                CONSTRAINT service_orders_received_by_fk FOREIGN KEY (store_id, received_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT service_orders_delivered_by_fk FOREIGN KEY (store_id, delivered_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX service_orders_status_idx ON service_orders (store_id, status, received_at DESC)');
        DB::statement('CREATE INDEX service_orders_customer_idx ON service_orders (store_id, customer_id, received_at DESC)');
        DB::statement("CREATE INDEX service_orders_technician_idx ON service_orders (store_id, assigned_technician_id) WHERE status IN ('em_diagnostico', 'aguardando_peca', 'em_conserto')");
        DB::statement('CREATE INDEX service_orders_delivered_idx ON service_orders (store_id, delivered_at) WHERE delivered_at IS NOT NULL');
        DB::statement('CREATE INDEX service_orders_origin_idx ON service_orders (store_id, origin_service_order_id) WHERE origin_service_order_id IS NOT NULL');
        DB::statement('CREATE INDEX service_orders_imei_idx ON service_orders (store_id, device_imei) WHERE device_imei IS NOT NULL');

        StoreRls::apply('service_orders');

        DB::statement('GRANT SELECT, INSERT, UPDATE ON service_orders TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS service_orders');
    }
};
