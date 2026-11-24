<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-51: despesas fixas (aluguel, internet...). O cadastro guarda valor, dia do vencimento e mes do reajuste anual; o
// sistema lanca a despesa do mes em store_expenses no dia do vencimento, ligada a despesa fixa e ao mes (no maximo um
// lancamento por despesa fixa e mes, garantido pelo banco). Mudanca de valor fica na auditoria (D-55).
return new class extends Migration
{
    private const DESPESA_ANTES = ['store_id', 'category', 'description', 'amount', 'spent_at', 'recorded_by_user_id', 'created_at'];

    private const CATEGORIAS = "('rent', 'energy', 'water', 'internet', 'phone', 'salaries', 'taxes', 'marketing', 'maintenance', 'supplies', 'other')";

    public function up(): void
    {
        DB::statement('CREATE TABLE store_recurring_expenses (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                public_id uuid NOT NULL DEFAULT gen_random_uuid(),
                category text NOT NULL,
                description varchar(200) NOT NULL,
                amount numeric(14,2) NOT NULL,
                due_day smallint NOT NULL,
                adjustment_month smallint NOT NULL,
                first_month date NOT NULL,
                last_adjusted_year integer NULL,
                ended_at timestamptz NULL,
                created_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT store_recurring_expenses_public_id_unique UNIQUE (public_id),
                CONSTRAINT store_recurring_expenses_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT store_recurring_expenses_category_check CHECK (category IN '.self::CATEGORIAS.'),
                CONSTRAINT store_recurring_expenses_description_check CHECK (char_length(trim(description)) >= 2),
                CONSTRAINT store_recurring_expenses_amount_check CHECK (amount > 0 AND amount <= 1000000.00),
                CONSTRAINT store_recurring_expenses_due_day_check CHECK (due_day BETWEEN 1 AND 31),
                CONSTRAINT store_recurring_expenses_adjustment_check CHECK (adjustment_month BETWEEN 1 AND 12),
                CONSTRAINT store_recurring_expenses_first_month_check CHECK (EXTRACT(DAY FROM first_month) = 1),
                CONSTRAINT store_recurring_expenses_creator_fk FOREIGN KEY (store_id, created_by_user_id) REFERENCES users (store_id, id)
            )');
        DB::statement('CREATE INDEX store_recurring_expenses_active_idx ON store_recurring_expenses (store_id) WHERE ended_at IS NULL');
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_store_recurring_expenses_no_delete() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                RAISE EXCEPTION 'despesa fixa nao pode ser apagada; encerre';
            END $$
            SQL);
        DB::statement('CREATE TRIGGER store_recurring_expenses_no_delete BEFORE DELETE ON store_recurring_expenses FOR EACH ROW EXECUTE FUNCTION tg_store_recurring_expenses_no_delete()');
        DB::statement('CREATE TRIGGER store_recurring_expenses_no_truncate BEFORE TRUNCATE ON store_recurring_expenses FOR EACH STATEMENT EXECUTE FUNCTION tg_store_recurring_expenses_no_delete()');
        StoreRls::apply('store_recurring_expenses');
        DB::statement('GRANT SELECT, INSERT ON store_recurring_expenses TO tecnocel_app');
        DB::statement('GRANT UPDATE (description, amount, due_day, adjustment_month, last_adjusted_year, ended_at) ON store_recurring_expenses TO tecnocel_app');
        DB::statement('REVOKE DELETE, TRUNCATE ON store_recurring_expenses FROM tecnocel_app');

        DB::statement(<<<'SQL'
            ALTER TABLE store_expenses
                ADD COLUMN recurring_expense_id bigint NULL,
                ADD COLUMN period_month date NULL,
                ADD CONSTRAINT store_expenses_recurring_check CHECK ((recurring_expense_id IS NULL) = (period_month IS NULL)),
                ADD CONSTRAINT store_expenses_recurring_fk FOREIGN KEY (store_id, recurring_expense_id) REFERENCES store_recurring_expenses (store_id, id)
            SQL);
        DB::statement('CREATE UNIQUE INDEX store_expenses_recurring_once ON store_expenses (store_id, recurring_expense_id, period_month) WHERE recurring_expense_id IS NOT NULL');
        $this->despesaImutavel([...self::DESPESA_ANTES, 'recurring_expense_id', 'period_month']);

        DB::statement('ALTER TABLE audit_entries DROP CONSTRAINT audit_entries_subject_check');
        DB::statement("ALTER TABLE audit_entries ADD CONSTRAINT audit_entries_subject_check CHECK (subject_type IN ('customer', 'stock_item', 'store_settings', 'recurring_expense'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE audit_entries DROP CONSTRAINT audit_entries_subject_check');
        DB::statement("ALTER TABLE audit_entries ADD CONSTRAINT audit_entries_subject_check CHECK (subject_type IN ('customer', 'stock_item', 'store_settings'))");
        DB::statement('DROP INDEX IF EXISTS store_expenses_recurring_once');
        DB::statement('ALTER TABLE store_expenses DROP CONSTRAINT IF EXISTS store_expenses_recurring_fk, DROP CONSTRAINT IF EXISTS store_expenses_recurring_check, DROP COLUMN IF EXISTS period_month, DROP COLUMN IF EXISTS recurring_expense_id');
        $this->despesaImutavel(self::DESPESA_ANTES);
        DB::statement('DROP TABLE IF EXISTS store_recurring_expenses');
        DB::statement('DROP FUNCTION IF EXISTS tg_store_recurring_expenses_no_delete()');
    }

    /**
     * Recria o gatilho da D-42 com a lista de colunas que nunca mudam depois de gravadas.
     *
     * @param  list<string>  $colunas
     */
    private function despesaImutavel(array $colunas): void
    {
        $novo = 'NEW.'.implode(', NEW.', $colunas);
        $velho = 'OLD.'.implode(', OLD.', $colunas);
        DB::statement(<<<SQL
            CREATE OR REPLACE FUNCTION tg_store_expenses_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS \$\$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'despesa nao pode ser apagada; anule (id %)', OLD.id;
                END IF;
                IF OLD.voided_at IS NOT NULL THEN
                    RAISE EXCEPTION 'despesa ja anulada nao muda (id %)', OLD.id;
                END IF;
                IF ({$novo}) IS DISTINCT FROM ({$velho}) THEN
                    RAISE EXCEPTION 'despesa e somente insercao: so a anulacao muda (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END \$\$
            SQL);
    }
};
