<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Lote 2.6 (OS-014, OS-015, DB-009): a decisao da versao so nasce junto da mudanca de situacao sent -> approved/refused,
// uma unica vez, e sem decisao os campos de decisao ficam vazios. Complementa tg_quote_version_frozen (lote 2.5) com um
// segundo gatilho, sem reescrever a migration anterior. Funcao de invocador (sem SECURITY DEFINER).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_quote_version_decision() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                IF NEW.decision IS NULL AND (NEW.decided_at IS NOT NULL OR NEW.decided_by_user_id IS NOT NULL
                   OR NEW.decision_channel IS NOT NULL OR NEW.approved_by_name IS NOT NULL) THEN
                    RAISE EXCEPTION 'decisao do orcamento incompleta: campos de decisao sem decisao (id %)', OLD.id;
                END IF;
                IF NEW.decision IS DISTINCT FROM OLD.decision THEN
                    IF OLD.decision IS NOT NULL THEN
                        RAISE EXCEPTION 'versao de orcamento congelada: a decisao so e gravada uma vez (id %)', OLD.id;
                    END IF;
                    IF OLD.status <> 'sent' OR NEW.status IS DISTINCT FROM NEW.decision THEN
                        RAISE EXCEPTION 'decisao so vale ao mover a versao enviada para aprovada ou recusada (id %)', OLD.id;
                    END IF;
                END IF;
                IF NEW.status IN ('approved', 'refused') AND OLD.status = 'sent' AND NEW.decision IS DISTINCT FROM NEW.status THEN
                    RAISE EXCEPTION 'situacao aprovada ou recusada exige a decisao correspondente (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER quote_versions_decision BEFORE UPDATE ON service_order_quote_versions FOR EACH ROW EXECUTE FUNCTION tg_quote_version_decision()');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS quote_versions_decision ON service_order_quote_versions');
        DB::statement('DROP FUNCTION IF EXISTS tg_quote_version_decision()');
    }
};
