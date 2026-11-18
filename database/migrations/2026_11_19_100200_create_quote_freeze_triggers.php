<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Gatilhos de congelamento do orcamento (OS-013, DB-009): versao enviada nunca muda de conteudo, nem para o dono.
// Funcoes de invocador (sem SECURITY DEFINER): leem as tabelas sob a mesma RLS de quem escreve.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_quote_version_frozen() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            DECLARE
                n integer;
                soma numeric(14,2);
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    IF OLD.status <> 'draft' THEN
                        RAISE EXCEPTION 'versao de orcamento congelada: nao pode ser apagada (id %)', OLD.id;
                    END IF;
                    RETURN OLD;
                END IF;

                IF NEW.store_id <> OLD.store_id OR NEW.service_order_id <> OLD.service_order_id OR NEW.number <> OLD.number
                   OR NEW.created_by_user_id <> OLD.created_by_user_id OR NEW.created_at <> OLD.created_at THEN
                    RAISE EXCEPTION 'versao de orcamento congelada: identidade da versao nao muda (id %)', OLD.id;
                END IF;

                IF OLD.status = 'draft' THEN
                    IF NEW.status = 'draft' THEN
                        RETURN NEW;
                    ELSIF NEW.status = 'sent' THEN
                        SELECT count(*), COALESCE(sum(line_total), 0) INTO n, soma
                          FROM public.service_order_quote_items WHERE store_id = OLD.store_id AND quote_version_id = OLD.id;
                        IF n = 0 THEN
                            RAISE EXCEPTION 'orcamento sem itens nao pode ser enviado (id %)', OLD.id;
                        END IF;
                        IF soma <> NEW.subtotal_amount THEN
                            RAISE EXCEPTION 'subtotal diverge da soma dos itens (id %)', OLD.id;
                        END IF;
                        IF NEW.decision IS NOT NULL OR NEW.decided_at IS NOT NULL THEN
                            RAISE EXCEPTION 'versao enviada nao nasce com decisao (id %)', OLD.id;
                        END IF;
                        NEW.sent_at := now();
                        RETURN NEW;
                    END IF;
                    RAISE EXCEPTION 'versao de orcamento congelada: rascunho so passa a enviada (id %)', OLD.id;
                END IF;

                -- Fora do rascunho: valores, observacao e envio nao mudam; so a situacao e a decisao avancam.
                IF NEW.subtotal_amount <> OLD.subtotal_amount OR NEW.discount_amount <> OLD.discount_amount
                   OR NEW.total_amount <> OLD.total_amount OR NEW.notes IS DISTINCT FROM OLD.notes
                   OR NEW.sent_at IS DISTINCT FROM OLD.sent_at OR NEW.sent_by_user_id IS DISTINCT FROM OLD.sent_by_user_id THEN
                    RAISE EXCEPTION 'versao de orcamento congelada: conteudo nao muda (id %)', OLD.id;
                END IF;
                IF NEW.status <> OLD.status AND NOT ((OLD.status = 'sent' AND NEW.status IN ('approved', 'refused', 'superseded'))
                   OR (OLD.status = 'approved' AND NEW.status = 'superseded')) THEN
                    RAISE EXCEPTION 'versao de orcamento congelada: transicao % para % nao permitida (id %)', OLD.status, NEW.status, OLD.id;
                END IF;
                IF (OLD.decision IS NOT NULL AND NEW.decision IS DISTINCT FROM OLD.decision)
                   OR (OLD.decided_at IS NOT NULL AND NEW.decided_at IS DISTINCT FROM OLD.decided_at)
                   OR (OLD.decided_by_user_id IS NOT NULL AND NEW.decided_by_user_id IS DISTINCT FROM OLD.decided_by_user_id)
                   OR (OLD.decision_channel IS NOT NULL AND NEW.decision_channel IS DISTINCT FROM OLD.decision_channel)
                   OR (OLD.approved_by_name IS NOT NULL AND NEW.approved_by_name IS DISTINCT FROM OLD.approved_by_name) THEN
                    RAISE EXCEPTION 'versao de orcamento congelada: a decisao so e gravada uma vez (id %)', OLD.id;
                END IF;
                IF OLD.status <> 'sent' AND (NEW.decision IS DISTINCT FROM OLD.decision OR NEW.decided_at IS DISTINCT FROM OLD.decided_at) THEN
                    RAISE EXCEPTION 'versao de orcamento congelada: so versao enviada recebe decisao (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER quote_versions_frozen BEFORE UPDATE OR DELETE ON service_order_quote_versions FOR EACH ROW EXECUTE FUNCTION tg_quote_version_frozen()');

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_quote_item_frozen() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            DECLARE
                alvo_store bigint;
                alvo_versao bigint;
                situacao text;
            BEGIN
                IF TG_OP = 'INSERT' THEN
                    alvo_store := NEW.store_id;
                    alvo_versao := NEW.quote_version_id;
                ELSE
                    alvo_store := OLD.store_id;
                    alvo_versao := OLD.quote_version_id;
                END IF;
                IF TG_OP = 'UPDATE' AND (NEW.store_id <> OLD.store_id OR NEW.quote_version_id <> OLD.quote_version_id) THEN
                    RAISE EXCEPTION 'item de orcamento nao muda de versao (id %)', OLD.id;
                END IF;

                SELECT status INTO situacao FROM public.service_order_quote_versions WHERE store_id = alvo_store AND id = alvo_versao;
                IF situacao IS NOT NULL AND situacao <> 'draft' THEN
                    RAISE EXCEPTION 'versao de orcamento congelada: itens so mudam em rascunho (versao %)', alvo_versao;
                END IF;
                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER quote_items_frozen BEFORE INSERT OR UPDATE OR DELETE ON service_order_quote_items FOR EACH ROW EXECUTE FUNCTION tg_quote_item_frozen()');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS quote_items_frozen ON service_order_quote_items');
        DB::statement('DROP FUNCTION IF EXISTS tg_quote_item_frozen()');
        DB::statement('DROP TRIGGER IF EXISTS quote_versions_frozen ON service_order_quote_versions');
        DB::statement('DROP FUNCTION IF EXISTS tg_quote_version_frozen()');
    }
};
