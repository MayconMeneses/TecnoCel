<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-50: estoque de pecas, acessorios e aparelhos (stock_items + livro stock_movements) e venda de aparelho celular
// (store_sales ganha os campos do aparelho e o item do estoque). O saldo e a soma dos movimentos (sem coluna de
// quantidade que possa divergir); o livro e somente insercao, com regra por tipo no banco e uma baixa e uma devolucao
// por venda no maximo. Aparelho e uma unidade por item (IMEI unico na loja); codigo de barras so em peca e acessorio.
return new class extends Migration
{
    private const VENDA_ANTES = ['store_id', 'kind', 'description', 'quantity', 'unit_price', 'amount', 'unit_cost', 'cost_amount', 'method', 'sold_at', 'recorded_by_user_id', 'created_at'];

    private const VENDA_DEPOIS = [...self::VENDA_ANTES, 'device_brand', 'device_model', 'device_condition', 'device_imei', 'device_color', 'device_storage', 'stock_item_id'];

    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE stock_items (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                public_id uuid NOT NULL DEFAULT gen_random_uuid(),
                kind text NOT NULL,
                name varchar(200) NOT NULL,
                barcode varchar(48) NULL,
                device_brand varchar(60) NULL,
                device_model varchar(80) NULL,
                device_condition text NULL,
                device_imei char(15) NULL,
                device_color varchar(40) NULL,
                device_storage varchar(20) NULL,
                unit_cost numeric(14,2) NULL,
                sale_price numeric(14,2) NULL,
                min_quantity integer NULL,
                archived_at timestamptz NULL,
                created_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT stock_items_public_id_unique UNIQUE (public_id),
                CONSTRAINT stock_items_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT stock_items_kind_check CHECK (kind IN ('part', 'accessory', 'device')),
                CONSTRAINT stock_items_name_check CHECK (char_length(trim(name)) >= 2),
                CONSTRAINT stock_items_barcode_check CHECK (barcode IS NULL OR (barcode ~ '^[ -~]{1,48}$' AND barcode = trim(barcode))),
                CONSTRAINT stock_items_device_check CHECK (
                    (kind = 'device' AND device_brand IS NOT NULL AND device_model IS NOT NULL AND device_condition IN ('new', 'refurbished', 'used')
                        AND barcode IS NULL AND min_quantity IS NULL)
                    OR (kind <> 'device' AND device_brand IS NULL AND device_model IS NULL AND device_condition IS NULL AND device_imei IS NULL
                        AND device_color IS NULL AND device_storage IS NULL)
                ),
                CONSTRAINT stock_items_imei_check CHECK (device_imei IS NULL OR device_imei ~ '^[0-9]{15}$'),
                CONSTRAINT stock_items_prices_check CHECK ((unit_cost IS NULL OR unit_cost BETWEEN 0 AND 100000.00) AND (sale_price IS NULL OR sale_price BETWEEN 0.01 AND 100000.00)),
                CONSTRAINT stock_items_min_check CHECK (min_quantity IS NULL OR min_quantity BETWEEN 0 AND 10000),
                CONSTRAINT stock_items_creator_fk FOREIGN KEY (store_id, created_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE UNIQUE INDEX stock_items_barcode_unique ON stock_items (store_id, barcode) WHERE barcode IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX stock_items_imei_unique ON stock_items (store_id, device_imei) WHERE device_imei IS NOT NULL');
        DB::statement('CREATE INDEX stock_items_kind_idx ON stock_items (store_id, kind, archived_at)');

        DB::statement(<<<'SQL'
            CREATE TABLE stock_movements (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                stock_item_id bigint NOT NULL,
                type text NOT NULL,
                quantity_delta integer NOT NULL,
                unit_cost numeric(14,2) NULL,
                reason varchar(200) NULL,
                store_sale_id bigint NULL,
                recorded_by_user_id bigint NOT NULL,
                occurred_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT stock_movements_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT stock_movements_item_fk FOREIGN KEY (store_id, stock_item_id) REFERENCES stock_items (store_id, id),
                CONSTRAINT stock_movements_sale_fk FOREIGN KEY (store_id, store_sale_id) REFERENCES store_sales (store_id, id),
                CONSTRAINT stock_movements_recorder_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT stock_movements_delta_check CHECK (quantity_delta <> 0 AND quantity_delta BETWEEN -10000 AND 10000),
                CONSTRAINT stock_movements_type_check CHECK (
                    (type = 'entry' AND quantity_delta > 0 AND store_sale_id IS NULL)
                    OR (type = 'sale' AND quantity_delta < 0 AND store_sale_id IS NOT NULL)
                    OR (type = 'sale_void' AND quantity_delta > 0 AND store_sale_id IS NOT NULL)
                    OR (type = 'adjustment' AND store_sale_id IS NULL AND reason IS NOT NULL AND char_length(trim(reason)) >= 2)
                ),
                CONSTRAINT stock_movements_cost_check CHECK (unit_cost IS NULL OR (type = 'entry' AND unit_cost BETWEEN 0 AND 100000.00))
            )
            SQL);
        DB::statement("CREATE UNIQUE INDEX stock_movements_sale_once ON stock_movements (store_id, store_sale_id) WHERE type = 'sale'");
        DB::statement("CREATE UNIQUE INDEX stock_movements_void_once ON stock_movements (store_id, store_sale_id) WHERE type = 'sale_void'");
        DB::statement('CREATE INDEX stock_movements_item_idx ON stock_movements (store_id, stock_item_id, occurred_at)');

        DB::statement('ALTER TABLE store_sales DROP CONSTRAINT store_sales_kind_check');
        DB::statement(<<<'SQL'
            ALTER TABLE store_sales
                ADD COLUMN device_brand varchar(60) NULL,
                ADD COLUMN device_model varchar(80) NULL,
                ADD COLUMN device_condition text NULL,
                ADD COLUMN device_imei char(15) NULL,
                ADD COLUMN device_color varchar(40) NULL,
                ADD COLUMN device_storage varchar(20) NULL,
                ADD COLUMN stock_item_id bigint NULL,
                ADD CONSTRAINT store_sales_kind_check CHECK (kind IN ('part', 'accessory', 'device')),
                ADD CONSTRAINT store_sales_device_check CHECK (
                    (kind = 'device' AND device_brand IS NOT NULL AND device_model IS NOT NULL AND device_condition IN ('new', 'refurbished', 'used') AND quantity = 1)
                    OR (kind <> 'device' AND device_brand IS NULL AND device_model IS NULL AND device_condition IS NULL AND device_imei IS NULL
                        AND device_color IS NULL AND device_storage IS NULL)
                ),
                ADD CONSTRAINT store_sales_imei_check CHECK (device_imei IS NULL OR device_imei ~ '^[0-9]{15}$'),
                ADD CONSTRAINT store_sales_stock_item_fk FOREIGN KEY (store_id, stock_item_id) REFERENCES stock_items (store_id, id)
            SQL);
        DB::statement('CREATE INDEX store_sales_stock_item_idx ON store_sales (store_id, stock_item_id) WHERE stock_item_id IS NOT NULL');
        $this->vendaImutavel(self::VENDA_DEPOIS);

        $this->livroImutavel();
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_stock_items_no_delete() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                RAISE EXCEPTION 'item do estoque nao pode ser apagado; arquive';
            END $$
            SQL);
        DB::statement('CREATE TRIGGER stock_items_no_delete BEFORE DELETE ON stock_items FOR EACH ROW EXECUTE FUNCTION tg_stock_items_no_delete()');
        DB::statement('CREATE TRIGGER stock_items_no_truncate BEFORE TRUNCATE ON stock_items FOR EACH STATEMENT EXECUTE FUNCTION tg_stock_items_no_delete()');

        foreach (['stock_items', 'stock_movements'] as $tabela) {
            StoreRls::apply($tabela);
            DB::statement("GRANT SELECT, INSERT ON {$tabela} TO tecnocel_app");
            DB::statement("REVOKE DELETE, TRUNCATE ON {$tabela} FROM tecnocel_app");
        }
        // So o que pode mudar no cadastro: precos, minimo, codigo de barras e arquivamento. Tipo, nome e aparelho nao mudam.
        DB::statement('GRANT UPDATE (unit_cost, sale_price, min_quantity, barcode, archived_at) ON stock_items TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS store_sales_stock_item_idx');
        DB::statement(<<<'SQL'
            ALTER TABLE store_sales
                DROP CONSTRAINT IF EXISTS store_sales_stock_item_fk,
                DROP CONSTRAINT IF EXISTS store_sales_imei_check,
                DROP CONSTRAINT IF EXISTS store_sales_device_check,
                DROP CONSTRAINT IF EXISTS store_sales_kind_check,
                DROP COLUMN IF EXISTS stock_item_id,
                DROP COLUMN IF EXISTS device_storage,
                DROP COLUMN IF EXISTS device_color,
                DROP COLUMN IF EXISTS device_imei,
                DROP COLUMN IF EXISTS device_condition,
                DROP COLUMN IF EXISTS device_model,
                DROP COLUMN IF EXISTS device_brand,
                ADD CONSTRAINT store_sales_kind_check CHECK (kind IN ('part', 'accessory'))
            SQL);
        $this->vendaImutavel(self::VENDA_ANTES);
        DB::statement('DROP TABLE IF EXISTS stock_movements');
        DB::statement('DROP TABLE IF EXISTS stock_items');
        DB::statement('DROP FUNCTION IF EXISTS tg_stock_movements_immutable()');
        DB::statement('DROP FUNCTION IF EXISTS tg_stock_items_no_delete()');
    }

    /**
     * Recria o gatilho da D-42 com a lista de colunas que nunca mudam depois de gravadas.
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

    private function livroImutavel(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_stock_movements_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                RAISE EXCEPTION 'movimento de estoque e somente insercao; corrija com um ajuste';
            END $$
            SQL);
        DB::statement('CREATE TRIGGER stock_movements_immutable BEFORE UPDATE OR DELETE ON stock_movements FOR EACH ROW EXECUTE FUNCTION tg_stock_movements_immutable()');
        DB::statement('CREATE TRIGGER stock_movements_no_truncate BEFORE TRUNCATE ON stock_movements FOR EACH STATEMENT EXECUTE FUNCTION tg_stock_movements_immutable()');
    }
};
