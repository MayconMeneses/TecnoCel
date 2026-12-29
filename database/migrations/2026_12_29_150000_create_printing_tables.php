<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-114 (etapa 4): impressora de cupom do balcao e a fila de impressao. O servidor monta o cupom; o navegador do posto
// so entrega os bytes. Cupom velho vence em 15 minutos e nao sai de repente.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE print_devices (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                public_id uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
                name varchar(60) NOT NULL,
                connection text NOT NULL DEFAULT 'serial',
                charset text NOT NULL DEFAULT 'plain',
                native_qr boolean NOT NULL DEFAULT false,
                opens_drawer boolean NOT NULL DEFAULT false,
                auto_orders boolean NOT NULL DEFAULT true,
                auto_sales boolean NOT NULL DEFAULT true,
                last_seen_at timestamptz NULL,
                archived_at timestamptz NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT print_devices_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT print_devices_connection_check CHECK (connection IN ('serial', 'ble')),
                CONSTRAINT print_devices_charset_check CHECK (charset IN ('cp860', 'cp858', 'plain'))
            )
            SQL);
        DB::statement('CREATE UNIQUE INDEX print_devices_name_unique ON print_devices (store_id, lower(name)) WHERE archived_at IS NULL');
        DB::statement(<<<'SQL'
            CREATE TABLE print_jobs (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                public_id uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
                kind text NOT NULL,
                service_order_id bigint NULL,
                checkout_id bigint NULL,
                device_id bigint NULL,
                status text NOT NULL DEFAULT 'pending',
                reprint boolean NOT NULL DEFAULT false,
                attempts integer NOT NULL DEFAULT 0,
                error varchar(200) NULL,
                expires_at timestamptz NOT NULL,
                claimed_at timestamptz NULL,
                finished_at timestamptz NULL,
                requested_by_user_id bigint NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT print_jobs_service_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT print_jobs_checkout_fk FOREIGN KEY (store_id, checkout_id) REFERENCES store_checkouts (store_id, id),
                CONSTRAINT print_jobs_device_fk FOREIGN KEY (store_id, device_id) REFERENCES print_devices (store_id, id),
                CONSTRAINT print_jobs_user_fk FOREIGN KEY (store_id, requested_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT print_jobs_status_check CHECK (status IN ('pending', 'printing', 'printed', 'failed', 'expired')),
                CONSTRAINT print_jobs_kind_check CHECK ((kind = 'receipt' AND checkout_id IS NOT NULL) OR (kind = 'test' AND device_id IS NOT NULL) OR (kind = 'service_order' AND service_order_id IS NOT NULL))
            )
            SQL);
        DB::statement("CREATE INDEX print_jobs_pending_idx ON print_jobs (store_id, id) WHERE status IN ('pending', 'printing')");
        DB::statement("CREATE UNIQUE INDEX print_jobs_first_order_ticket_unique ON print_jobs (store_id, service_order_id) WHERE kind = 'service_order' AND NOT reprint");
        foreach (['print_devices', 'print_jobs'] as $t) {
            StoreRls::apply($t);
            DB::statement("GRANT SELECT, INSERT, UPDATE ON $t TO tecnocel_app");
        }
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS print_jobs');
        DB::statement('DROP TABLE IF EXISTS print_devices');
    }
};
