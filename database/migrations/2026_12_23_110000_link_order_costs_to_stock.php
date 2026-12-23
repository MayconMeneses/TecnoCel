<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * D-100: a peca usada no conserto sai do estoque. O custo da OS guarda o item do estoque e o livro de estoque ganha dois
 * tipos ligados ao custo: order_use (saida) e order_return (volta quando o custo e anulado), um de cada por custo.
 */
return new class extends Migration
{
    private const COLUNAS = ['store_id', 'service_order_id', 'kind', 'description', 'quantity', 'amount', 'incurred_at', 'recorded_by_user_id', 'created_at'];

    private const TIPOS = <<<'SQL'
        (type = 'entry' AND quantity_delta > 0 AND store_sale_id IS NULL)
        OR (type = 'sale' AND quantity_delta < 0 AND store_sale_id IS NOT NULL)
        OR (type = 'sale_void' AND quantity_delta > 0 AND store_sale_id IS NOT NULL)
        OR (type = 'adjustment' AND store_sale_id IS NULL AND reason IS NOT NULL AND char_length(trim(reason)) >= 2)
        SQL;

    public function up(): void
    {
        DB::statement('ALTER TABLE service_order_costs ADD COLUMN stock_item_id bigint NULL');
        DB::statement('ALTER TABLE service_order_costs ADD CONSTRAINT service_order_costs_stock_item_fk FOREIGN KEY (store_id, stock_item_id) REFERENCES stock_items (store_id, id)');
        DB::statement("ALTER TABLE service_order_costs ADD CONSTRAINT service_order_costs_stock_kind_check CHECK (stock_item_id IS NULL OR kind = 'part')");
        DB::statement('CREATE INDEX service_order_costs_stock_item_idx ON service_order_costs (store_id, stock_item_id) WHERE stock_item_id IS NOT NULL');
        $this->custoImutavel([...self::COLUNAS, 'stock_item_id']);

        DB::statement('ALTER TABLE stock_movements ADD COLUMN service_order_cost_id bigint NULL');
        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_order_cost_fk FOREIGN KEY (store_id, service_order_cost_id) REFERENCES service_order_costs (store_id, id)');
        $this->tipos('(service_order_cost_id IS NULL AND ('.self::TIPOS."))
            OR (type = 'order_use' AND quantity_delta < 0 AND service_order_cost_id IS NOT NULL AND store_sale_id IS NULL)
            OR (type = 'order_return' AND quantity_delta > 0 AND service_order_cost_id IS NOT NULL AND store_sale_id IS NULL)");
        DB::statement("CREATE UNIQUE INDEX stock_movements_order_use_once ON stock_movements (store_id, service_order_cost_id) WHERE type = 'order_use'");
        DB::statement("CREATE UNIQUE INDEX stock_movements_order_return_once ON stock_movements (store_id, service_order_cost_id) WHERE type = 'order_return'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX stock_movements_order_return_once');
        DB::statement('DROP INDEX stock_movements_order_use_once');
        $this->tipos(self::TIPOS);
        DB::statement('ALTER TABLE stock_movements DROP COLUMN service_order_cost_id');
        $this->custoImutavel(self::COLUNAS);
        DB::statement('ALTER TABLE service_order_costs DROP COLUMN stock_item_id');
    }

    private function tipos(string $regra): void
    {
        DB::statement('ALTER TABLE stock_movements DROP CONSTRAINT stock_movements_type_check');
        DB::statement("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_type_check CHECK ({$regra})");
    }

    /** @param  list<string>  $colunas  o que nunca muda depois de gravado */
    private function custoImutavel(array $colunas): void
    {
        $novo = 'NEW.'.implode(', NEW.', $colunas);
        $velho = 'OLD.'.implode(', OLD.', $colunas);
        DB::statement(<<<SQL
            CREATE OR REPLACE FUNCTION tg_service_order_cost_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS \$\$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'custo da OS nao pode ser apagado; anule (id %)', OLD.id;
                END IF;
                IF OLD.voided_at IS NOT NULL THEN
                    RAISE EXCEPTION 'custo da OS ja anulado nao muda (id %)', OLD.id;
                END IF;
                IF ({$novo}) IS DISTINCT FROM ({$velho}) THEN
                    RAISE EXCEPTION 'custo da OS e somente insercao: so a anulacao muda (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END \$\$
            SQL);
    }
};
