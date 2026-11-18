<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Desconto percentual do orcamento (FINANCIAL_RULES, EX-05): guarda os pontos-base para o rascunho reabrir em % e
// nao virar valor fixo (que deixaria de acompanhar o subtotal). O banco confere o arredondamento unico, meio para cima,
// e congela a coluna fora do rascunho com um gatilho proprio, sem reescrever tg_quote_version_frozen. Sem SECURITY DEFINER.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE service_order_quote_versions ADD COLUMN discount_basis_points integer');
        DB::statement(<<<'SQL'
            ALTER TABLE service_order_quote_versions ADD CONSTRAINT quote_versions_discount_percent_check CHECK (
                discount_basis_points IS NULL OR (
                    discount_basis_points BETWEEN 0 AND 10000
                    AND discount_amount = floor((subtotal_amount * 100 * discount_basis_points + 5000) / 10000) / 100
                )
            )
            SQL);
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_quote_version_discount_frozen() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                IF OLD.status <> 'draft' AND NEW.discount_basis_points IS DISTINCT FROM OLD.discount_basis_points THEN
                    RAISE EXCEPTION 'versao de orcamento congelada: desconto nao muda (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER quote_versions_discount_frozen BEFORE UPDATE ON service_order_quote_versions FOR EACH ROW EXECUTE FUNCTION tg_quote_version_discount_frozen()');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS quote_versions_discount_frozen ON service_order_quote_versions');
        DB::statement('DROP FUNCTION IF EXISTS tg_quote_version_discount_frozen()');
        DB::statement('ALTER TABLE service_order_quote_versions DROP CONSTRAINT IF EXISTS quote_versions_discount_percent_check');
        DB::statement('ALTER TABLE service_order_quote_versions DROP COLUMN IF EXISTS discount_basis_points');
    }
};
