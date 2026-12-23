<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-99: link para o cliente acompanhar a OS. O endereco nao e guardado (e assinado pela APP_KEY, TrackingToken): a linha
// so diz se o link vale. No maximo um link ativo por OS; cancelar grava quem e quando, e nada e apagado.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE TABLE service_order_tracking_links (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                created_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                revoked_at timestamptz,
                revoked_by_user_id bigint,
                CONSTRAINT service_order_tracking_links_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT service_order_tracking_links_revoked_check CHECK ((revoked_at IS NULL) = (revoked_by_user_id IS NULL)),
                CONSTRAINT service_order_tracking_links_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT service_order_tracking_links_created_by_fk FOREIGN KEY (store_id, created_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT service_order_tracking_links_revoked_by_fk FOREIGN KEY (store_id, revoked_by_user_id) REFERENCES users (store_id, id)
            )');
        DB::statement('CREATE UNIQUE INDEX service_order_tracking_links_active_unique ON service_order_tracking_links (store_id, service_order_id) WHERE revoked_at IS NULL');
        StoreRls::apply('service_order_tracking_links');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON service_order_tracking_links FROM tecnocel_app');
        DB::statement('GRANT SELECT, INSERT, UPDATE (revoked_at, revoked_by_user_id) ON service_order_tracking_links TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS service_order_tracking_links');
    }
};
