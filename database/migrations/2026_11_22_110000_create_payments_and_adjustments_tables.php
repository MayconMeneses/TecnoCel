<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// payments e financial_adjustments (lote 3.2, FIN-008, FIN-009, D-21, D-22, T-11): livros somente insercao. Pagamento e
// estorno com valor positivo (o tipo da o sentido) e chave de idempotencia; ajuste assinado com motivo. O gatilho
// tg_money_guard trava a OS e confere no banco o que a Action ja valida (D-22, teto, estorno, OS sem conserto).
// Garantia coberta (regra d) entra no lote 3.5, com warranty_claims. docs/database/04-orcamentos-financeiro.md.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE payments (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                type text NOT NULL,
                amount numeric(14,2) NOT NULL,
                method text NOT NULL,
                occurred_at timestamptz NOT NULL DEFAULT now(),
                recorded_by_user_id bigint NOT NULL,
                refund_of_payment_id bigint NULL,
                reason varchar(300) NULL,
                idempotency_key varchar(64) NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT payments_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT payments_idempotency_unique UNIQUE (store_id, idempotency_key),
                CONSTRAINT payments_type_check CHECK (type IN ('payment', 'refund')),
                CONSTRAINT payments_amount_check CHECK (amount > 0 AND amount <= 1000000.00),
                CONSTRAINT payments_method_check CHECK (method IN ('cash', 'pix', 'debit_card', 'credit_card')),
                CONSTRAINT payments_refund_link_check CHECK ((type = 'payment') = (refund_of_payment_id IS NULL)),
                CONSTRAINT payments_refund_reason_check CHECK (type <> 'refund' OR (reason IS NOT NULL AND char_length(trim(reason)) >= 5)),
                CONSTRAINT payments_idempotency_check CHECK (idempotency_key ~ '^[A-Za-z0-9]{16,64}$'),
                CONSTRAINT payments_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT payments_recorder_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT payments_refund_of_fk FOREIGN KEY (store_id, refund_of_payment_id) REFERENCES payments (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX payments_order_idx ON payments (store_id, service_order_id, occurred_at)');
        DB::statement('CREATE INDEX payments_period_idx ON payments (store_id, occurred_at)');
        DB::statement('CREATE INDEX payments_refund_of_idx ON payments (store_id, refund_of_payment_id) WHERE refund_of_payment_id IS NOT NULL');

        DB::statement(<<<'SQL'
            CREATE TABLE financial_adjustments (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                amount numeric(14,2) NOT NULL,
                reason varchar(300) NOT NULL,
                created_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT financial_adjustments_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT financial_adjustments_amount_check CHECK (amount <> 0 AND abs(amount) <= 1000000.00),
                CONSTRAINT financial_adjustments_reason_check CHECK (char_length(trim(reason)) >= 5),
                CONSTRAINT financial_adjustments_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT financial_adjustments_creator_fk FOREIGN KEY (store_id, created_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX financial_adjustments_order_idx ON financial_adjustments (store_id, service_order_id)');

        $this->guardFunction();
        DB::statement('CREATE TRIGGER payments_money_guard BEFORE INSERT ON payments FOR EACH ROW EXECUTE FUNCTION tg_money_guard()');
        DB::statement('CREATE TRIGGER financial_adjustments_money_guard BEFORE INSERT ON financial_adjustments FOR EACH ROW EXECUTE FUNCTION tg_money_guard()');
        $this->immutability();

        foreach (['payments', 'financial_adjustments'] as $tabela) {
            StoreRls::apply($tabela);
            DB::statement("GRANT SELECT, INSERT ON $tabela TO tecnocel_app");
            DB::statement("REVOKE UPDATE, DELETE, TRUNCATE ON $tabela FROM tecnocel_app");
        }
    }

    /**
     * Backstop no banco das regras de dinheiro da OS (a Action valida antes, com mensagem amigavel). Publico: o down
     * do lote 3.3 recria esta versao (a do 3.3 le a view service_order_financials).
     */
    public function guardFunction(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_money_guard() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            DECLARE
                os record;
                aprovado numeric(14,2);
                base numeric(14,2);
                ajustes numeric(14,2);
                recebido numeric(14,2);
                original record;
                estornado numeric(14,2);
            BEGIN
                SELECT status, outcome, charged_base_amount INTO os FROM public.service_orders
                    WHERE store_id = NEW.store_id AND id = NEW.service_order_id FOR UPDATE;

                -- Estorno: sempre possivel ate o saldo estornavel do pagamento original (inclusive em OS sem conserto).
                -- A trava da OS acima serializa todo lancamento de dinheiro dela (o app nao tem UPDATE em payments,
                -- entao nao pode usar FOR UPDATE na linha do pagamento). IFs aninhados: ajuste nao tem coluna type.
                IF TG_TABLE_NAME = 'payments' THEN
                    IF NEW.type = 'refund' THEN
                        SELECT id, type, amount, service_order_id INTO original FROM public.payments
                            WHERE store_id = NEW.store_id AND id = NEW.refund_of_payment_id;
                        IF original.id IS NULL OR original.type <> 'payment' OR original.service_order_id <> NEW.service_order_id THEN
                            RAISE EXCEPTION 'estorno deve apontar um pagamento da mesma OS';
                        END IF;
                        SELECT COALESCE(sum(amount), 0) INTO estornado FROM public.payments
                            WHERE store_id = NEW.store_id AND refund_of_payment_id = NEW.refund_of_payment_id;
                        IF estornado + NEW.amount > original.amount THEN
                            RAISE EXCEPTION 'estorno acima do saldo estornavel do pagamento';
                        END IF;
                        RETURN NEW;
                    END IF;
                END IF;

                SELECT total_amount INTO aprovado FROM public.service_order_quote_versions
                    WHERE store_id = NEW.store_id AND service_order_id = NEW.service_order_id AND status = 'approved'
                    ORDER BY number DESC LIMIT 1;
                IF aprovado IS NULL THEN
                    RAISE EXCEPTION 'dinheiro da OS so depois de orcamento aprovado (D-22)';
                END IF;
                IF os.outcome = 'not_repaired' THEN
                    RAISE EXCEPTION 'OS sem conserto nao recebe pagamento nem ajuste';
                END IF;
                base := CASE WHEN os.status = 'entregue' THEN os.charged_base_amount ELSE aprovado END;
                SELECT COALESCE(sum(amount), 0) INTO ajustes FROM public.financial_adjustments
                    WHERE store_id = NEW.store_id AND service_order_id = NEW.service_order_id;
                SELECT COALESCE(sum(CASE type WHEN 'payment' THEN amount ELSE -amount END), 0) INTO recebido FROM public.payments
                    WHERE store_id = NEW.store_id AND service_order_id = NEW.service_order_id;

                IF TG_TABLE_NAME = 'financial_adjustments' THEN
                    IF base + ajustes + NEW.amount < 0 OR base + ajustes + NEW.amount < recebido THEN
                        RAISE EXCEPTION 'ajuste deixaria o cobrado negativo ou abaixo do recebido';
                    END IF;
                    RETURN NEW;
                END IF;

                IF recebido + NEW.amount > base + ajustes THEN
                    RAISE EXCEPTION 'pagamento acima do saldo da OS';
                END IF;
                RETURN NEW;
            END $$
            SQL);
    }

    /** T-11: lancamento confirmado nao muda nem some, nem pelo dono (o REVOKE ja barra o app). */
    private function immutability(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_money_ledger_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                RAISE EXCEPTION 'lancamento financeiro e imutavel (%): corrija com estorno ou novo ajuste', TG_TABLE_NAME;
            END $$
            SQL);
        foreach (['payments', 'financial_adjustments'] as $tabela) {
            DB::statement("CREATE TRIGGER {$tabela}_immutable BEFORE UPDATE OR DELETE ON $tabela FOR EACH ROW EXECUTE FUNCTION tg_money_ledger_immutable()");
            DB::statement("CREATE TRIGGER {$tabela}_no_truncate BEFORE TRUNCATE ON $tabela FOR EACH STATEMENT EXECUTE FUNCTION tg_money_ledger_immutable()");
        }
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS financial_adjustments');
        DB::statement('DROP TABLE IF EXISTS payments');
        DB::statement('DROP FUNCTION IF EXISTS tg_money_guard()');
        DB::statement('DROP FUNCTION IF EXISTS tg_money_ledger_immutable()');
    }
};
