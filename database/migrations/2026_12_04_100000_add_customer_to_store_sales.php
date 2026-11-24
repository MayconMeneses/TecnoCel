<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-56: termo de garantia da venda de aparelho. A venda ganha o cliente comprador (do cadastro, opcional; obrigatorio
// so pela tela na venda de aparelho) e um identificador publico para o link do PDF (o id interno nao aparece na URL).
// Os dois entram na lista de colunas que nunca mudam depois de gravadas.
return new class extends Migration
{
    private const VENDA = ['store_id', 'kind', 'description', 'quantity', 'unit_price', 'amount', 'unit_cost', 'cost_amount', 'method', 'sold_at', 'recorded_by_user_id', 'created_at', 'device_brand', 'device_model', 'device_condition', 'device_imei', 'device_color', 'device_storage', 'stock_item_id', 'checkout_id'];

    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE store_sales
                ADD COLUMN public_id uuid NOT NULL DEFAULT gen_random_uuid(),
                ADD COLUMN customer_id bigint NULL,
                ADD CONSTRAINT store_sales_public_id_unique UNIQUE (public_id),
                ADD CONSTRAINT store_sales_customer_fk FOREIGN KEY (store_id, customer_id) REFERENCES customers (store_id, id)
            SQL);
        DB::statement('CREATE INDEX store_sales_customer_idx ON store_sales (store_id, customer_id) WHERE customer_id IS NOT NULL');
        $this->vendaImutavel([...self::VENDA, 'public_id', 'customer_id']);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS store_sales_customer_idx');
        DB::statement('ALTER TABLE store_sales DROP CONSTRAINT IF EXISTS store_sales_customer_fk, DROP CONSTRAINT IF EXISTS store_sales_public_id_unique, DROP COLUMN IF EXISTS customer_id, DROP COLUMN IF EXISTS public_id');
        $this->vendaImutavel(self::VENDA);
    }

    /**
     * Recria o gatilho da venda (D-42, D-50, D-53) com as colunas que nunca mudam depois de gravadas.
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
