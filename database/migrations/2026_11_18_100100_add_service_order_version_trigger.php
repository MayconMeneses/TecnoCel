<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// service_orders.version (concorrencia otimista, OS-D12): o banco incrementa a cada UPDATE e carimba updated_at,
// de modo que nenhum caminho de escrita esquece. O motor compara a versao esperada (409 se mudou).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_service_order_bump_version() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                NEW.version := OLD.version + 1;
                NEW.updated_at := now();
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER service_orders_bump_version BEFORE UPDATE ON service_orders FOR EACH ROW EXECUTE FUNCTION tg_service_order_bump_version()');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS service_orders_bump_version ON service_orders');
        DB::statement('DROP FUNCTION IF EXISTS tg_service_order_bump_version()');
    }
};
