<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Lote 3.5 (OS-021, OS-D04, OS-D05, FIN-D05, FIN-D06, D-03): retorno em garantia. docs/database/05.
// warranty_claims nasce junto com a OS de retorno (mesma transacao), com a cobertura PENDENTE: quem abre (ADM, ATD) nao
// decide; quem tem warranty.coverage_decide (ADM, TEC) decide uma vez so, antes do conserto, e a decisao fica imutavel.
// INTERPRETACAO que concilia docs/database/05 (coverage NOT NULL na criacao) com a PERMISSIONS_MATRIX.
// A view service_order_financials passa a tratar o retorno coberto: sem dinheiro e custo como custo de garantia.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE warranty_claims (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                original_service_order_id bigint NOT NULL,
                claimed_quote_item_id bigint NULL,
                complaint_at timestamptz NOT NULL,
                defect_noticed_at timestamptz NULL,
                term_state text NOT NULL,
                term_basis text NULL,
                term_days integer NULL,
                term_ends_on date NULL,
                opened_by_user_id bigint NOT NULL,
                coverage text NULL,
                coverage_reason varchar(500) NULL,
                decided_by_user_id bigint NULL,
                decided_at timestamptz NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT warranty_claims_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT warranty_claims_order_unique UNIQUE (store_id, service_order_id),
                CONSTRAINT warranty_claims_distinct_check CHECK (original_service_order_id <> service_order_id),
                CONSTRAINT warranty_claims_term_state_check CHECK (term_state IN ('within_term', 'expired', 'pending_definition')),
                CONSTRAINT warranty_claims_term_check CHECK ((term_state = 'pending_definition') = (term_ends_on IS NULL)),
                CONSTRAINT warranty_claims_coverage_check CHECK (coverage IS NULL OR coverage IN ('covered', 'not_covered')),
                CONSTRAINT warranty_claims_decision_check CHECK (
                    (coverage IS NULL AND coverage_reason IS NULL AND decided_by_user_id IS NULL AND decided_at IS NULL)
                    OR (coverage IS NOT NULL AND char_length(trim(coverage_reason)) >= 10 AND decided_by_user_id IS NOT NULL AND decided_at IS NOT NULL)
                ),
                CONSTRAINT warranty_claims_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT warranty_claims_original_fk FOREIGN KEY (store_id, original_service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT warranty_claims_item_fk FOREIGN KEY (store_id, claimed_quote_item_id) REFERENCES service_order_quote_items (store_id, id),
                CONSTRAINT warranty_claims_opener_fk FOREIGN KEY (store_id, opened_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT warranty_claims_decider_fk FOREIGN KEY (store_id, decided_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX warranty_claims_original_idx ON warranty_claims (store_id, original_service_order_id)');

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_warranty_claim_rules() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                IF TG_OP = 'INSERT' THEN
                    IF NOT EXISTS (SELECT 1 FROM public.service_orders WHERE store_id = NEW.store_id AND id = NEW.service_order_id
                                   AND kind = 'warranty_return' AND origin_service_order_id = NEW.original_service_order_id) THEN
                        RAISE EXCEPTION 'reclamacao de garantia precisa de OS de retorno vinculada a original';
                    END IF;
                    IF NOT EXISTS (SELECT 1 FROM public.service_orders WHERE store_id = NEW.store_id AND id = NEW.original_service_order_id
                                   AND kind = 'standard' AND status = 'entregue' AND outcome = 'repaired') THEN
                        RAISE EXCEPTION 'retorno em garantia so de OS entregue e consertada (OS-D04)';
                    END IF;
                    RETURN NEW;
                END IF;
                IF OLD.coverage IS NOT NULL THEN
                    RAISE EXCEPTION 'decisao de cobertura ja registrada e imutavel (OS-D05)';
                END IF;
                IF (NEW.store_id, NEW.service_order_id, NEW.original_service_order_id, NEW.claimed_quote_item_id, NEW.complaint_at, NEW.defect_noticed_at,
                    NEW.term_state, NEW.term_basis, NEW.term_days, NEW.term_ends_on, NEW.opened_by_user_id, NEW.created_at)
                    IS DISTINCT FROM (OLD.store_id, OLD.service_order_id, OLD.original_service_order_id, OLD.claimed_quote_item_id, OLD.complaint_at, OLD.defect_noticed_at,
                    OLD.term_state, OLD.term_basis, OLD.term_days, OLD.term_ends_on, OLD.opened_by_user_id, OLD.created_at) THEN
                    RAISE EXCEPTION 'reclamacao de garantia: so a decisao de cobertura pode ser registrada';
                END IF;
                IF NOT EXISTS (SELECT 1 FROM public.service_orders WHERE store_id = NEW.store_id AND id = NEW.service_order_id
                               AND status IN ('recebido', 'em_diagnostico')) THEN
                    RAISE EXCEPTION 'cobertura so pode ser decidida antes do conserto (OS-D05)';
                END IF;
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER warranty_claims_rules BEFORE INSERT OR UPDATE ON warranty_claims FOR EACH ROW EXECUTE FUNCTION tg_warranty_claim_rules()');
        // Funcao generica das tabelas somente insercao (migration de security_events); nao e criada nem removida aqui.
        DB::statement('CREATE TRIGGER warranty_claims_no_delete BEFORE DELETE ON warranty_claims FOR EACH ROW EXECUTE FUNCTION tg_block_mutation()');
        DB::statement('CREATE TRIGGER warranty_claims_no_truncate BEFORE TRUNCATE ON warranty_claims FOR EACH STATEMENT EXECUTE FUNCTION tg_block_mutation()');

        StoreRls::apply('warranty_claims');
        DB::statement('GRANT SELECT, INSERT ON warranty_claims TO tecnocel_app');
        DB::statement('GRANT UPDATE (coverage, coverage_reason, decided_by_user_id, decided_at) ON warranty_claims TO tecnocel_app');
        DB::statement('REVOKE DELETE, TRUNCATE ON warranty_claims FROM tecnocel_app');

        $this->view();
    }

    /** Mesmas colunas, ordem e tipos da view do 3.3; muda so accepts_money, direct_cost e warranty_cost. */
    private function view(): void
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
                   (q.total_amount IS NOT NULL AND so.outcome IS DISTINCT FROM 'not_repaired' AND wc.coverage IS DISTINCT FROM 'covered') AS accepts_money,
                   (CASE WHEN wc.coverage = 'covered' THEN 0 ELSE COALESCE(c.cost, 0) END)::numeric(14,2) AS direct_cost,
                   (CASE WHEN wc.coverage = 'covered' THEN COALESCE(c.cost, 0) ELSE 0 END)::numeric(14,2) AS warranty_cost
            FROM public.service_orders so
            LEFT JOIN public.warranty_claims wc ON wc.store_id = so.store_id AND wc.service_order_id = so.id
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

    public function down(): void
    {
        // Volta a view do lote 3.3 (sem warranty_claims) antes de remover a tabela.
        $anterior = require database_path('migrations/2026_11_22_120000_create_service_order_financials_view.php');
        $anterior->view();
        DB::statement('DROP TABLE IF EXISTS warranty_claims');
        DB::statement('DROP FUNCTION IF EXISTS tg_warranty_claim_rules()');
    }
};
