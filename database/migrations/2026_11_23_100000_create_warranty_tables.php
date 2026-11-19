<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Lote 3.4 (OS-016 a OS-019, G-13): garantia. docs/database/05-garantia-whatsapp.md e 01-plataforma-identidade.md.
// - warranty_legal_parameters (P3, sem store_id e sem RLS): prazo legal e marco inicial definidos pelo parecer juridico.
//   Nasce VAZIA: sem linha, o sistema mostra "pendente de definicao" e nao calcula prazo. So o dono escreve; imutavel.
// - store_settings: garantia contratual da loja (so estende a legal) e termo com versao.
// - warranties (P2): termo contratual vigente no dia da entrega da OS consertada; somente insercao.
return new class extends Migration
{
    public function up(): void
    {
        // Imutabilidade: reaproveita tg_block_mutation, a funcao generica das tabelas somente insercao (nasce na
        // migration de security_events). Esta migration nao a cria nem a remove.
        DB::statement(<<<'SQL'
            CREATE TABLE warranty_legal_parameters (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                effective_from date NOT NULL,
                legal_days integer NOT NULL,
                start_basis text NOT NULL,
                legal_review_ref varchar(200) NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT warranty_legal_parameters_effective_unique UNIQUE (effective_from),
                CONSTRAINT warranty_legal_parameters_days_check CHECK (legal_days IN (30, 90)),
                CONSTRAINT warranty_legal_parameters_basis_check CHECK (start_basis IN ('completion', 'availability', 'pickup')),
                CONSTRAINT warranty_legal_parameters_review_check CHECK (char_length(trim(legal_review_ref)) >= 3)
            )
            SQL);
        DB::statement('GRANT SELECT ON warranty_legal_parameters TO tecnocel_app');
        DB::statement('REVOKE INSERT, UPDATE, DELETE, TRUNCATE ON warranty_legal_parameters FROM tecnocel_app');
        $this->imutavel('warranty_legal_parameters');

        DB::statement(<<<'SQL'
            ALTER TABLE store_settings
                ADD COLUMN contractual_warranty_days integer NOT NULL DEFAULT 0,
                ADD COLUMN warranty_terms_text text NULL,
                ADD COLUMN warranty_terms_version integer NOT NULL DEFAULT 1,
                ADD CONSTRAINT store_settings_contractual_days_check CHECK (contractual_warranty_days BETWEEN 0 AND 3650),
                ADD CONSTRAINT store_settings_terms_text_check CHECK (warranty_terms_text IS NULL OR char_length(warranty_terms_text) <= 8000),
                ADD CONSTRAINT store_settings_terms_version_check CHECK (warranty_terms_version >= 1)
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE warranties (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                contractual_extra_days integer NOT NULL,
                terms_version integer NOT NULL,
                terms_text text NULL,
                created_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT warranties_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT warranties_order_unique UNIQUE (store_id, service_order_id),
                CONSTRAINT warranties_extra_days_check CHECK (contractual_extra_days BETWEEN 0 AND 3650),
                CONSTRAINT warranties_terms_version_check CHECK (terms_version >= 1),
                CONSTRAINT warranties_terms_text_check CHECK (terms_text IS NULL OR char_length(terms_text) <= 8000),
                CONSTRAINT warranties_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT warranties_creator_fk FOREIGN KEY (store_id, created_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_warranty_requires_repaired_delivery() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM public.service_orders WHERE store_id = NEW.store_id AND id = NEW.service_order_id
                               AND status = 'entregue' AND outcome = 'repaired') THEN
                    RAISE EXCEPTION 'garantia so para OS entregue e consertada (D-02)';
                END IF;
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER warranties_requires_repaired_delivery BEFORE INSERT ON warranties FOR EACH ROW EXECUTE FUNCTION tg_warranty_requires_repaired_delivery()');
        StoreRls::apply('warranties');
        DB::statement('GRANT SELECT, INSERT ON warranties TO tecnocel_app');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON warranties FROM tecnocel_app');
        $this->imutavel('warranties');
    }

    private function imutavel(string $tabela): void
    {
        DB::statement("CREATE TRIGGER {$tabela}_immutable BEFORE UPDATE OR DELETE ON $tabela FOR EACH ROW EXECUTE FUNCTION tg_block_mutation()");
        DB::statement("CREATE TRIGGER {$tabela}_no_truncate BEFORE TRUNCATE ON $tabela FOR EACH STATEMENT EXECUTE FUNCTION tg_block_mutation()");
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS warranties');
        DB::statement('DROP FUNCTION IF EXISTS tg_warranty_requires_repaired_delivery()');
        DB::statement('ALTER TABLE store_settings DROP CONSTRAINT IF EXISTS store_settings_contractual_days_check, DROP CONSTRAINT IF EXISTS store_settings_terms_text_check, DROP CONSTRAINT IF EXISTS store_settings_terms_version_check');
        DB::statement('ALTER TABLE store_settings DROP COLUMN IF EXISTS contractual_warranty_days, DROP COLUMN IF EXISTS warranty_terms_text, DROP COLUMN IF EXISTS warranty_terms_version');
        DB::statement('DROP TABLE IF EXISTS warranty_legal_parameters');
    }
};
