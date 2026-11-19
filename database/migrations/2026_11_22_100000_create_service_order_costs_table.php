<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// service_order_costs (lote 3.1, FIN-003, T-11): custos diretos da OS (peca, servico terceirizado, outros), somente
// insercao. Correcao por anulacao (voided_*) e nova linha; nunca DELETE. docs/database/04-orcamentos-financeiro.md.
// tecnocel_app: SELECT, INSERT e UPDATE so das tres colunas de anulacao. Gatilho de invocador: nenhuma outra coluna
// muda, e a linha so e anulada uma vez (vale ate para o dono). Datas gravadas pelo servidor (FINANCIAL_RULES secao 4).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE service_order_costs (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                kind text NOT NULL,
                description varchar(200) NOT NULL,
                quantity integer NOT NULL DEFAULT 1,
                amount numeric(14,2) NOT NULL,
                incurred_at timestamptz NOT NULL DEFAULT now(),
                recorded_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                voided_at timestamptz NULL,
                voided_by_user_id bigint NULL,
                voided_reason varchar(200) NULL,
                CONSTRAINT service_order_costs_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT service_order_costs_kind_check CHECK (kind IN ('part', 'third_party_service', 'other')),
                CONSTRAINT service_order_costs_description_check CHECK (char_length(trim(description)) >= 2),
                CONSTRAINT service_order_costs_quantity_check CHECK (quantity BETWEEN 1 AND 1000),
                CONSTRAINT service_order_costs_amount_check CHECK (amount >= 0 AND amount <= 100000.00),
                CONSTRAINT service_order_costs_voided_check CHECK (
                    (voided_at IS NULL AND voided_by_user_id IS NULL AND voided_reason IS NULL)
                    OR (voided_at IS NOT NULL AND voided_by_user_id IS NOT NULL AND voided_reason IS NOT NULL AND char_length(trim(voided_reason)) >= 2)
                ),
                CONSTRAINT service_order_costs_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT service_order_costs_recorder_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT service_order_costs_voider_fk FOREIGN KEY (store_id, voided_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX service_order_costs_order_idx ON service_order_costs (store_id, service_order_id)');
        DB::statement('CREATE INDEX service_order_costs_incurred_idx ON service_order_costs (store_id, incurred_at) WHERE voided_at IS NULL');

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_service_order_cost_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'custo da OS nao pode ser apagado; anule (id %)', OLD.id;
                END IF;
                IF OLD.voided_at IS NOT NULL THEN
                    RAISE EXCEPTION 'custo da OS ja anulado nao muda (id %)', OLD.id;
                END IF;
                IF (NEW.store_id, NEW.service_order_id, NEW.kind, NEW.description, NEW.quantity, NEW.amount, NEW.incurred_at, NEW.recorded_by_user_id, NEW.created_at)
                    IS DISTINCT FROM (OLD.store_id, OLD.service_order_id, OLD.kind, OLD.description, OLD.quantity, OLD.amount, OLD.incurred_at, OLD.recorded_by_user_id, OLD.created_at) THEN
                    RAISE EXCEPTION 'custo da OS e somente insercao: so a anulacao muda (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER service_order_costs_immutable BEFORE UPDATE OR DELETE ON service_order_costs FOR EACH ROW EXECUTE FUNCTION tg_service_order_cost_immutable()');
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_service_order_cost_no_truncate() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                RAISE EXCEPTION 'custos da OS nao podem ser apagados em massa';
            END $$
            SQL);
        DB::statement('CREATE TRIGGER service_order_costs_no_truncate BEFORE TRUNCATE ON service_order_costs FOR EACH STATEMENT EXECUTE FUNCTION tg_service_order_cost_no_truncate()');

        StoreRls::apply('service_order_costs');

        DB::statement('GRANT SELECT, INSERT ON service_order_costs TO tecnocel_app');
        DB::statement('GRANT UPDATE (voided_at, voided_by_user_id, voided_reason) ON service_order_costs TO tecnocel_app');
        DB::statement('REVOKE DELETE, TRUNCATE ON service_order_costs FROM tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS service_order_costs');
        DB::statement('DROP FUNCTION IF EXISTS tg_service_order_cost_immutable()');
        DB::statement('DROP FUNCTION IF EXISTS tg_service_order_cost_no_truncate()');
    }
};
