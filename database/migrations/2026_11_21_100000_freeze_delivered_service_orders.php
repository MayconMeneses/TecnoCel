<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// OS-011 (lote 2.8): OS entregue nao muda mais no banco, nem pelo dono. Exclusao ja e negada ao app (REVOKE DELETE);
// este gatilho barra UPDATE de qualquer coluna (status, quem retirou, valor cobrado, datas). Ajustes de cobranca,
// pagamentos e garantia vivem em tabelas proprias. Funcao de invocador, sem SECURITY DEFINER.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_service_order_delivered_frozen() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                IF OLD.status = 'entregue' THEN
                    RAISE EXCEPTION 'ordem de servico entregue congelada: nao muda (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER service_orders_delivered_frozen BEFORE UPDATE ON service_orders FOR EACH ROW EXECUTE FUNCTION tg_service_order_delivered_frozen()');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS service_orders_delivered_frozen ON service_orders');
        DB::statement('DROP FUNCTION IF EXISTS tg_service_order_delivered_frozen()');
    }
};
