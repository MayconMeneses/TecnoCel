<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-70 (muda a D-06 so aqui): senha ou padrao de desbloqueio informado pelo cliente, numa tabela propria, separada da OS,
// so com o texto criptografado pela aplicacao (nunca em texto puro). Por loja, com RLS. A aplicacao so insere, le e
// apaga; nao edita. Um gatilho apaga a senha quando a OS e entregue ou cancelada: nenhum caminho deixa a senha para tras.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE TABLE service_order_unlock_secrets (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                ciphertext text NOT NULL,
                created_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT unlock_secrets_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT unlock_secrets_order_unique UNIQUE (store_id, service_order_id),
                CONSTRAINT unlock_secrets_ciphertext_check CHECK (char_length(ciphertext) BETWEEN 40 AND 4000),
                CONSTRAINT unlock_secrets_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT unlock_secrets_creator_fk FOREIGN KEY (store_id, created_by_user_id) REFERENCES users (store_id, id)
            )');
        StoreRls::apply('service_order_unlock_secrets');
        DB::statement('GRANT SELECT, INSERT, DELETE ON service_order_unlock_secrets TO tecnocel_app');
        DB::statement('REVOKE UPDATE, TRUNCATE ON service_order_unlock_secrets FROM tecnocel_app');

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_forget_unlock_secret() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                IF NEW.status IN ('entregue', 'cancelado') AND OLD.status IS DISTINCT FROM NEW.status THEN
                    DELETE FROM public.service_order_unlock_secrets WHERE store_id = NEW.store_id AND service_order_id = NEW.id;
                END IF;
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER service_orders_forget_unlock_secret AFTER UPDATE OF status ON service_orders FOR EACH ROW EXECUTE FUNCTION tg_forget_unlock_secret()');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS service_orders_forget_unlock_secret ON service_orders');
        DB::statement('DROP FUNCTION IF EXISTS tg_forget_unlock_secret()');
        DB::statement('DROP TABLE IF EXISTS service_order_unlock_secrets');
    }
};
