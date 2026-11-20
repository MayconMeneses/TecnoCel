<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-42: despesas gerais da loja (store_expenses) e vendas avulsas de pecas e acessorios (store_sales), sem estoque e
// sem nota fiscal. Mesmo padrao do livro de custos (service_order_costs, T-11): somente insercao, correcao por
// anulacao (voided_*) e nova linha, nunca DELETE; RLS forcada; tecnocel_app so INSERT, SELECT e UPDATE das tres
// colunas de anulacao; gatilho de invocador barra qualquer outra mudanca e a segunda anulacao (vale ate para o dono).
return new class extends Migration
{
    private const ANULACAO = <<<'SQL'
        (voided_at IS NULL AND voided_by_user_id IS NULL AND voided_reason IS NULL)
        OR (voided_at IS NOT NULL AND voided_by_user_id IS NOT NULL AND voided_reason IS NOT NULL AND char_length(trim(voided_reason)) >= 2)
        SQL;

    public function up(): void
    {
        DB::statement(<<<SQL
            CREATE TABLE store_expenses (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                category text NOT NULL,
                description varchar(200) NOT NULL,
                amount numeric(14,2) NOT NULL,
                spent_at timestamptz NOT NULL,
                recorded_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                voided_at timestamptz NULL,
                voided_by_user_id bigint NULL,
                voided_reason varchar(200) NULL,
                CONSTRAINT store_expenses_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT store_expenses_category_check CHECK (category IN ('rent', 'energy', 'water', 'internet', 'phone', 'salaries', 'taxes', 'marketing', 'maintenance', 'supplies', 'other')),
                CONSTRAINT store_expenses_description_check CHECK (char_length(trim(description)) >= 2),
                CONSTRAINT store_expenses_amount_check CHECK (amount > 0 AND amount <= 1000000.00),
                CONSTRAINT store_expenses_voided_check CHECK ({$this->anulacao()}),
                CONSTRAINT store_expenses_recorder_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT store_expenses_voider_fk FOREIGN KEY (store_id, voided_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX store_expenses_spent_idx ON store_expenses (store_id, spent_at)');
        DB::statement('CREATE INDEX store_expenses_voided_idx ON store_expenses (store_id, voided_at) WHERE voided_at IS NOT NULL');

        DB::statement(<<<SQL
            CREATE TABLE store_sales (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                kind text NOT NULL,
                description varchar(200) NOT NULL,
                quantity integer NOT NULL,
                unit_price numeric(14,2) NOT NULL,
                amount numeric(14,2) NOT NULL,
                unit_cost numeric(14,2) NULL,
                cost_amount numeric(14,2) NULL,
                method text NOT NULL,
                sold_at timestamptz NOT NULL DEFAULT now(),
                recorded_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                voided_at timestamptz NULL,
                voided_by_user_id bigint NULL,
                voided_reason varchar(200) NULL,
                CONSTRAINT store_sales_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT store_sales_kind_check CHECK (kind IN ('part', 'accessory')),
                CONSTRAINT store_sales_description_check CHECK (char_length(trim(description)) >= 2),
                CONSTRAINT store_sales_quantity_check CHECK (quantity BETWEEN 1 AND 1000),
                CONSTRAINT store_sales_unit_price_check CHECK (unit_price > 0 AND unit_price <= 100000.00),
                CONSTRAINT store_sales_amount_check CHECK (amount = unit_price * quantity),
                CONSTRAINT store_sales_cost_check CHECK (
                    (unit_cost IS NULL AND cost_amount IS NULL)
                    OR (unit_cost >= 0 AND unit_cost <= 100000.00 AND cost_amount = unit_cost * quantity)
                ),
                CONSTRAINT store_sales_method_check CHECK (method IN ('cash', 'pix', 'debit_card', 'credit_card')),
                CONSTRAINT store_sales_voided_check CHECK ({$this->anulacao()}),
                CONSTRAINT store_sales_recorder_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT store_sales_voider_fk FOREIGN KEY (store_id, voided_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX store_sales_sold_idx ON store_sales (store_id, sold_at)');
        DB::statement('CREATE INDEX store_sales_voided_idx ON store_sales (store_id, voided_at) WHERE voided_at IS NOT NULL');

        $this->imutavel('store_expenses', 'despesa', ['store_id', 'category', 'description', 'amount', 'spent_at', 'recorded_by_user_id', 'created_at']);
        $this->imutavel('store_sales', 'venda', ['store_id', 'kind', 'description', 'quantity', 'unit_price', 'amount', 'unit_cost', 'cost_amount', 'method', 'sold_at', 'recorded_by_user_id', 'created_at']);
    }

    public function down(): void
    {
        foreach (['store_sales', 'store_expenses'] as $tabela) {
            DB::statement("DROP TABLE IF EXISTS {$tabela}");
            DB::statement("DROP FUNCTION IF EXISTS tg_{$tabela}_immutable()");
            DB::statement("DROP FUNCTION IF EXISTS tg_{$tabela}_no_truncate()");
        }
    }

    private function anulacao(): string
    {
        return self::ANULACAO;
    }

    /** @param  list<string>  $colunas  tudo o que nunca muda depois de gravado */
    private function imutavel(string $tabela, string $nome, array $colunas): void
    {
        $novo = 'NEW.'.implode(', NEW.', $colunas);
        $velho = 'OLD.'.implode(', OLD.', $colunas);
        DB::statement(<<<SQL
            CREATE OR REPLACE FUNCTION tg_{$tabela}_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS \$\$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION '{$nome} nao pode ser apagada; anule (id %)', OLD.id;
                END IF;
                IF OLD.voided_at IS NOT NULL THEN
                    RAISE EXCEPTION '{$nome} ja anulada nao muda (id %)', OLD.id;
                END IF;
                IF ({$novo}) IS DISTINCT FROM ({$velho}) THEN
                    RAISE EXCEPTION '{$nome} e somente insercao: so a anulacao muda (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END \$\$
            SQL);
        DB::statement("CREATE TRIGGER {$tabela}_immutable BEFORE UPDATE OR DELETE ON {$tabela} FOR EACH ROW EXECUTE FUNCTION tg_{$tabela}_immutable()");
        DB::statement(<<<SQL
            CREATE OR REPLACE FUNCTION tg_{$tabela}_no_truncate() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS \$\$
            BEGIN
                RAISE EXCEPTION '{$tabela} nao pode ser apagada em massa';
            END \$\$
            SQL);
        DB::statement("CREATE TRIGGER {$tabela}_no_truncate BEFORE TRUNCATE ON {$tabela} FOR EACH STATEMENT EXECUTE FUNCTION tg_{$tabela}_no_truncate()");

        StoreRls::apply($tabela);
        DB::statement("GRANT SELECT, INSERT ON {$tabela} TO tecnocel_app");
        DB::statement("GRANT UPDATE (voided_at, voided_by_user_id, voided_reason) ON {$tabela} TO tecnocel_app");
        DB::statement("REVOKE DELETE, TRUNCATE ON {$tabela} FROM tecnocel_app");
    }
};
