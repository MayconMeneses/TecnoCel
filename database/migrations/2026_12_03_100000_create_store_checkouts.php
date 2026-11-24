<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-53 (carrinho): venda com varios itens. Cada item continua sendo uma linha de store_sales (relatorio, anulacao e
// baixa do estoque iguais), ligada ao fechamento do carrinho (store_checkouts). A chave do carrinho e unica: o mesmo
// envio repetido (duplo clique, reenvio) devolve a mesma venda, sem baixa dupla.
return new class extends Migration
{
    private const VENDA = ['store_id', 'kind', 'description', 'quantity', 'unit_price', 'amount', 'unit_cost', 'cost_amount', 'method', 'sold_at', 'recorded_by_user_id', 'created_at', 'device_brand', 'device_model', 'device_condition', 'device_imei', 'device_color', 'device_storage', 'stock_item_id'];

    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE store_checkouts (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                request_key varchar(64) NOT NULL,
                items integer NOT NULL,
                total numeric(14,2) NOT NULL,
                method text NOT NULL,
                recorded_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT store_checkouts_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT store_checkouts_key_unique UNIQUE (store_id, request_key),
                CONSTRAINT store_checkouts_key_check CHECK (request_key ~ '^[0-9a-f]{32}$'),
                CONSTRAINT store_checkouts_items_check CHECK (items BETWEEN 1 AND 100),
                CONSTRAINT store_checkouts_total_check CHECK (total > 0),
                CONSTRAINT store_checkouts_method_check CHECK (method IN ('cash', 'pix', 'debit_card', 'credit_card')),
                CONSTRAINT store_checkouts_recorder_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_store_checkouts_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                RAISE EXCEPTION 'fechamento de carrinho e somente insercao';
            END $$
            SQL);
        DB::statement('CREATE TRIGGER store_checkouts_immutable BEFORE UPDATE OR DELETE ON store_checkouts FOR EACH ROW EXECUTE FUNCTION tg_store_checkouts_immutable()');
        DB::statement('CREATE TRIGGER store_checkouts_no_truncate BEFORE TRUNCATE ON store_checkouts FOR EACH STATEMENT EXECUTE FUNCTION tg_store_checkouts_immutable()');
        StoreRls::apply('store_checkouts');
        DB::statement('GRANT SELECT, INSERT ON store_checkouts TO tecnocel_app');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON store_checkouts FROM tecnocel_app');

        DB::statement('ALTER TABLE store_sales ADD COLUMN checkout_id bigint NULL, ADD CONSTRAINT store_sales_checkout_fk FOREIGN KEY (store_id, checkout_id) REFERENCES store_checkouts (store_id, id)');
        DB::statement('CREATE INDEX store_sales_checkout_idx ON store_sales (store_id, checkout_id) WHERE checkout_id IS NOT NULL');
        $this->vendaImutavel([...self::VENDA, 'checkout_id']);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS store_sales_checkout_idx');
        DB::statement('ALTER TABLE store_sales DROP CONSTRAINT IF EXISTS store_sales_checkout_fk, DROP COLUMN IF EXISTS checkout_id');
        $this->vendaImutavel(self::VENDA);
        DB::statement('DROP TABLE IF EXISTS store_checkouts');
        DB::statement('DROP FUNCTION IF EXISTS tg_store_checkouts_immutable()');
    }

    /**
     * Recria o gatilho da venda (D-42, D-50) com as colunas que nunca mudam depois de gravadas.
     *
     * @param  list<string>  $colunas
     */
    private function vendaImutavel(array $colunas): void
    {
        $novo = 'NEW.'.implode(', NEW.', $colunas);
        $velho = 'OLD.'.implode(', OLD.', $colunas);
        DB::statement(<<<SQL
            CREATE OR REPLACE FUNCTION tg_store_sales_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS \$\$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'venda nao pode ser apagada; anule (id %)', OLD.id;
                END IF;
                IF OLD.voided_at IS NOT NULL THEN
                    RAISE EXCEPTION 'venda ja anulada nao muda (id %)', OLD.id;
                END IF;
                IF ({$novo}) IS DISTINCT FROM ({$velho}) THEN
                    RAISE EXCEPTION 'venda e somente insercao: so a anulacao muda (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END \$\$
            SQL);
    }
};
