<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-72: fiado. A venda e o fechamento do carrinho continuam com o preco; a parte fiada fica em credit_amount e abre uma
// divida do cliente (customer_debts). Recebimentos e abatimentos sao livros proprios, somente insercao; o saldo e
// derivado (valor - recebido - abatido). A OS reaproveita o "a receber" da D-17: so a data combinada e guardada.
// Avisos fechados do painel (30 dias e de 15 em 15), por usuario e ciclo. Tudo com RLS, FK composta e sem SECURITY DEFINER.
return new class extends Migration
{
    private const VENDA = ['store_id', 'kind', 'description', 'quantity', 'unit_price', 'amount', 'unit_cost', 'cost_amount', 'method', 'sold_at', 'recorded_by_user_id', 'created_at', 'device_brand', 'device_model', 'device_condition', 'device_imei', 'device_color', 'device_storage', 'stock_item_id', 'checkout_id', 'public_id', 'customer_id', 'device_type', 'card_machine_id', 'card_installments', 'card_fee_payer', 'card_surcharge', 'card_fee', 'cash_tendered'];

    public function up(): void
    {
        foreach (['store_sales' => 'amount', 'store_checkouts' => 'total'] as $tabela => $valor) {
            DB::statement(<<<SQL
                ALTER TABLE {$tabela}
                    ADD COLUMN credit_amount numeric(14,2) NOT NULL DEFAULT 0,
                    ALTER COLUMN method DROP NOT NULL,
                    ADD CONSTRAINT {$tabela}_credit_amount_check CHECK (credit_amount >= 0 AND credit_amount <= {$valor}),
                    ADD CONSTRAINT {$tabela}_method_or_credit_check CHECK (method IS NOT NULL OR credit_amount = {$valor})
                SQL);
        }
        $this->vendaImutavel([...self::VENDA, 'credit_amount']);

        DB::statement("CREATE TABLE customer_debts (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                public_id uuid NOT NULL,
                customer_id bigint NOT NULL,
                store_sale_id bigint NULL,
                checkout_id bigint NULL,
                description text NOT NULL,
                amount numeric(14,2) NOT NULL,
                due_on date NULL,
                opened_at timestamptz NOT NULL DEFAULT now(),
                created_by_user_id bigint NOT NULL,
                closed_at timestamptz NULL,
                closed_reason text NULL,
                CONSTRAINT customer_debts_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT customer_debts_public_id_unique UNIQUE (store_id, public_id),
                CONSTRAINT customer_debts_sale_unique UNIQUE (store_id, store_sale_id),
                CONSTRAINT customer_debts_checkout_unique UNIQUE (store_id, checkout_id),
                CONSTRAINT customer_debts_one_origin_check CHECK (num_nonnulls(store_sale_id, checkout_id) = 1),
                CONSTRAINT customer_debts_amount_check CHECK (amount > 0),
                CONSTRAINT customer_debts_description_check CHECK (char_length(description) BETWEEN 1 AND 300),
                CONSTRAINT customer_debts_closed_check CHECK ((closed_at IS NULL) = (closed_reason IS NULL)),
                CONSTRAINT customer_debts_closed_reason_check CHECK (closed_reason IS NULL OR closed_reason IN ('quitado', 'venda_anulada')),
                CONSTRAINT customer_debts_customer_fk FOREIGN KEY (store_id, customer_id) REFERENCES customers (store_id, id),
                CONSTRAINT customer_debts_sale_fk FOREIGN KEY (store_id, store_sale_id) REFERENCES store_sales (store_id, id),
                CONSTRAINT customer_debts_checkout_fk FOREIGN KEY (store_id, checkout_id) REFERENCES store_checkouts (store_id, id),
                CONSTRAINT customer_debts_creator_fk FOREIGN KEY (store_id, created_by_user_id) REFERENCES users (store_id, id)
            )");
        DB::statement('CREATE INDEX customer_debts_customer_idx ON customer_debts (store_id, customer_id)');
        DB::statement('CREATE INDEX customer_debts_open_idx ON customer_debts (store_id, opened_at) WHERE closed_at IS NULL');

        DB::statement("CREATE TABLE customer_debt_receipts (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                public_id uuid NOT NULL,
                debt_id bigint NOT NULL,
                amount numeric(14,2) NOT NULL,
                method text NOT NULL,
                card_machine_id bigint NULL,
                card_installments smallint NULL,
                card_fee_payer text NULL,
                card_surcharge numeric(14,2) NULL,
                card_fee numeric(14,2) NULL,
                cash_tendered numeric(14,2) NULL,
                occurred_at timestamptz NOT NULL DEFAULT now(),
                recorded_by_user_id bigint NOT NULL,
                idempotency_key text NOT NULL,
                CONSTRAINT customer_debt_receipts_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT customer_debt_receipts_key_unique UNIQUE (store_id, idempotency_key),
                CONSTRAINT customer_debt_receipts_amount_check CHECK (amount > 0),
                CONSTRAINT customer_debt_receipts_method_check CHECK (method IN ('cash', 'pix', 'debit_card', 'credit_card')),
                CONSTRAINT customer_debt_receipts_card_details_check CHECK (
                    (card_machine_id IS NULL AND card_installments IS NULL AND card_fee_payer IS NULL AND card_surcharge IS NULL AND card_fee IS NULL)
                    OR (method IN ('credit_card', 'debit_card') AND card_machine_id IS NOT NULL AND card_installments BETWEEN 1 AND 12
                        AND card_fee_payer IN ('customer', 'store') AND card_surcharge >= 0 AND card_fee >= 0
                        AND (method = 'credit_card' OR card_installments = 1))),
                CONSTRAINT customer_debt_receipts_cash_tendered_check CHECK (cash_tendered IS NULL OR (method = 'cash' AND cash_tendered >= amount)),
                CONSTRAINT customer_debt_receipts_debt_fk FOREIGN KEY (store_id, debt_id) REFERENCES customer_debts (store_id, id),
                CONSTRAINT customer_debt_receipts_machine_fk FOREIGN KEY (store_id, card_machine_id) REFERENCES card_machines (store_id, id),
                CONSTRAINT customer_debt_receipts_user_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id)
            )");
        DB::statement('CREATE INDEX customer_debt_receipts_debt_idx ON customer_debt_receipts (store_id, debt_id)');
        DB::statement('CREATE INDEX customer_debt_receipts_occurred_idx ON customer_debt_receipts (store_id, occurred_at)');

        DB::statement('CREATE TABLE customer_debt_writeoffs (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                debt_id bigint NOT NULL,
                amount numeric(14,2) NOT NULL,
                reason text NOT NULL,
                recorded_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT customer_debt_writeoffs_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT customer_debt_writeoffs_amount_check CHECK (amount > 0),
                CONSTRAINT customer_debt_writeoffs_reason_check CHECK (char_length(reason) BETWEEN 5 AND 300),
                CONSTRAINT customer_debt_writeoffs_debt_fk FOREIGN KEY (store_id, debt_id) REFERENCES customer_debts (store_id, id),
                CONSTRAINT customer_debt_writeoffs_user_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id)
            )');
        DB::statement('CREATE INDEX customer_debt_writeoffs_debt_idx ON customer_debt_writeoffs (store_id, debt_id)');

        DB::statement('CREATE TABLE service_order_credit_terms (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                due_on date NULL,
                created_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT service_order_credit_terms_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT service_order_credit_terms_order_unique UNIQUE (store_id, service_order_id),
                CONSTRAINT service_order_credit_terms_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT service_order_credit_terms_user_fk FOREIGN KEY (store_id, created_by_user_id) REFERENCES users (store_id, id)
            )');

        DB::statement("CREATE TABLE debt_reminder_dismissals (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                user_id bigint NOT NULL,
                debt_key text NOT NULL,
                cycle smallint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT debt_reminder_dismissals_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT debt_reminder_dismissals_unique UNIQUE (store_id, user_id, debt_key, cycle),
                CONSTRAINT debt_reminder_dismissals_key_check CHECK (debt_key ~ '^(debt|os):[0-9]+$'),
                CONSTRAINT debt_reminder_dismissals_cycle_check CHECK (cycle >= 0),
                CONSTRAINT debt_reminder_dismissals_user_fk FOREIGN KEY (store_id, user_id) REFERENCES users (store_id, id)
            )");

        foreach (['customer_debt_receipts', 'customer_debt_writeoffs', 'service_order_credit_terms', 'debt_reminder_dismissals'] as $tabela) {
            StoreRls::apply($tabela);
            DB::statement("GRANT SELECT, INSERT ON {$tabela} TO tecnocel_app");
            DB::statement("REVOKE UPDATE, DELETE, TRUNCATE ON {$tabela} FROM tecnocel_app");
        }
        StoreRls::apply('customer_debts');
        DB::statement('GRANT SELECT, INSERT ON customer_debts TO tecnocel_app');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON customer_debts FROM tecnocel_app');
        DB::statement('GRANT UPDATE (closed_at, closed_reason) ON customer_debts TO tecnocel_app');
    }

    public function down(): void
    {
        foreach (['debt_reminder_dismissals', 'service_order_credit_terms', 'customer_debt_writeoffs', 'customer_debt_receipts', 'customer_debts'] as $tabela) {
            DB::statement("DROP TABLE IF EXISTS {$tabela}");
        }
        $this->vendaImutavel(self::VENDA);
        foreach (['store_sales' => 'amount', 'store_checkouts' => 'total'] as $tabela => $valor) {
            DB::statement("ALTER TABLE {$tabela} DROP CONSTRAINT IF EXISTS {$tabela}_method_or_credit_check, DROP CONSTRAINT IF EXISTS {$tabela}_credit_amount_check, DROP COLUMN IF EXISTS credit_amount");
        }
    }

    /** @param  list<string>  $colunas */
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
