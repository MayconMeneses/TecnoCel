<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Lote 3.3 (FIN-001, FIN-002, FIN-005, FIN-D10 a FIN-D12, T-11): view service_order_financials, fonte unica das formulas
// por OS (FINANCIAL_RULES secoes 2 e 3). security_invoker: respeita a RLS de quem consulta. O gatilho tg_money_guard
// passa a ler a mesma view, entao PHP e banco nao divergem. Diferencas do desenho em docs/database/04:
// a versao aprovada vem por LATERAL (a de maior numero; um JOIN simples duplicaria a OS com duas aprovacoes);
// a receber e credito usam GREATEST(0, ...); custo de garantia fica 0 ate warranty_claims (lote 3.5).
return new class extends Migration
{
    public function up(): void
    {
        $this->view();
        DB::statement('GRANT SELECT ON service_order_financials TO tecnocel_app');
        $this->guard();
    }

    /** Definicao da view do lote 3.3. Publica: o down do lote 3.5 volta a ela (a do 3.5 le warranty_claims). */
    public function view(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW service_order_financials WITH (security_invoker = on) AS
            SELECT so.store_id, so.id AS service_order_id, so.kind, so.status, so.outcome,
                   q.total_amount AS approved_amount,
                   COALESCE(a.adj, 0)::numeric(14,2) AS adjustments_amount,
                   COALESCE(p.net, 0)::numeric(14,2) AS received_net,
                   (CASE WHEN so.status = 'entregue' THEN so.charged_base_amount ELSE q.total_amount END + COALESCE(a.adj, 0))::numeric(14,2) AS ceiling_amount,
                   CASE WHEN so.status = 'entregue' THEN (so.charged_base_amount + COALESCE(a.adj, 0))::numeric(14,2) END AS charged_amount,
                   CASE WHEN so.status = 'entregue' THEN GREATEST(0, so.charged_base_amount + COALESCE(a.adj, 0) - COALESCE(p.net, 0))::numeric(14,2) END AS receivable_amount,
                   CASE WHEN so.status = 'entregue' THEN GREATEST(0, COALESCE(p.net, 0) - so.charged_base_amount - COALESCE(a.adj, 0))::numeric(14,2) END AS credit_amount,
                   (q.total_amount IS NOT NULL AND so.outcome IS DISTINCT FROM 'not_repaired') AS accepts_money,
                   COALESCE(c.cost, 0)::numeric(14,2) AS direct_cost,
                   0::numeric(14,2) AS warranty_cost
            FROM public.service_orders so
            LEFT JOIN LATERAL (SELECT v.total_amount FROM public.service_order_quote_versions v
                WHERE v.store_id = so.store_id AND v.service_order_id = so.id AND v.status = 'approved'
                ORDER BY v.number DESC LIMIT 1) q ON true
            LEFT JOIN LATERAL (SELECT sum(x.amount) AS adj FROM public.financial_adjustments x
                WHERE x.store_id = so.store_id AND x.service_order_id = so.id) a ON true
            LEFT JOIN LATERAL (SELECT sum(CASE x.type WHEN 'payment' THEN x.amount ELSE -x.amount END) AS net FROM public.payments x
                WHERE x.store_id = so.store_id AND x.service_order_id = so.id) p ON true
            LEFT JOIN LATERAL (SELECT sum(x.amount) AS cost FROM public.service_order_costs x
                WHERE x.store_id = so.store_id AND x.service_order_id = so.id AND x.voided_at IS NULL) c ON true
            SQL);
    }

    private function guard(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_money_guard() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            DECLARE
                f record;
                original record;
                estornado numeric(14,2);
            BEGIN
                -- Trava a OS: serializa todo lancamento de dinheiro dela; depois le os livros ja confirmados.
                PERFORM 1 FROM public.service_orders WHERE store_id = NEW.store_id AND id = NEW.service_order_id FOR UPDATE;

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

                SELECT approved_amount, received_net, ceiling_amount, accepts_money INTO f FROM public.service_order_financials
                    WHERE store_id = NEW.store_id AND service_order_id = NEW.service_order_id;
                IF f.approved_amount IS NULL THEN
                    RAISE EXCEPTION 'dinheiro da OS so depois de orcamento aprovado (D-22)';
                END IF;
                IF NOT f.accepts_money THEN
                    RAISE EXCEPTION 'OS sem conserto nao recebe pagamento nem ajuste';
                END IF;

                IF TG_TABLE_NAME = 'financial_adjustments' THEN
                    IF f.ceiling_amount + NEW.amount < 0 OR f.ceiling_amount + NEW.amount < f.received_net THEN
                        RAISE EXCEPTION 'ajuste deixaria o cobrado negativo ou abaixo do recebido';
                    END IF;
                    RETURN NEW;
                END IF;

                IF f.received_net + NEW.amount > f.ceiling_amount THEN
                    RAISE EXCEPTION 'pagamento acima do saldo da OS';
                END IF;
                RETURN NEW;
            END $$
            SQL);
    }

    public function down(): void
    {
        // Volta o gatilho para a versao do lote 3.2 (sem a view) antes de remover a view.
        $anterior = require database_path('migrations/2026_11_22_110000_create_payments_and_adjustments_tables.php');
        $anterior->guardFunction();
        DB::statement('DROP VIEW IF EXISTS service_order_financials');
    }
};
