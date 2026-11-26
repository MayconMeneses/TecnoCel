<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-58: o protocolo da OS passa a ser "numero/ano" (001/26) e a contagem recomeca em 1 a cada ano, por loja.
// O ano (completo, ex.: 2026) fica em service_orders.number_year e o contador guarda o ano da ultima reserva.
// O valor padrao (ano corrente no fuso da loja) preenche as linhas que ja existem sem UPDATE: a reescrita da tabela
// nao passa pelos gatilhos de OS entregue nem pela RLS. Todas as OS existentes foram abertas em 2026.
return new class extends Migration
{
    private const ANO = "(date_part('year', now() AT TIME ZONE 'America/Fortaleza'))::smallint";

    public function up(): void
    {
        DB::statement('ALTER TABLE service_orders ADD COLUMN number_year smallint NOT NULL DEFAULT '.self::ANO);
        DB::statement('ALTER TABLE service_orders ADD CONSTRAINT service_orders_number_year_check CHECK (number_year BETWEEN 1900 AND 9999)');
        DB::statement('ALTER TABLE service_orders DROP CONSTRAINT service_orders_store_number_unique');
        DB::statement('ALTER TABLE service_orders ADD CONSTRAINT service_orders_store_year_number_unique UNIQUE (store_id, number_year, number)');

        DB::statement('ALTER TABLE store_settings ADD COLUMN service_order_number_year smallint NOT NULL DEFAULT '.self::ANO);
        DB::statement('ALTER TABLE store_settings ADD CONSTRAINT store_settings_os_number_year_check CHECK (service_order_number_year BETWEEN 1900 AND 9999)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE store_settings DROP CONSTRAINT IF EXISTS store_settings_os_number_year_check');
        DB::statement('ALTER TABLE store_settings DROP COLUMN IF EXISTS service_order_number_year');
        DB::statement('ALTER TABLE service_orders DROP CONSTRAINT IF EXISTS service_orders_store_year_number_unique');
        DB::statement('ALTER TABLE service_orders ADD CONSTRAINT service_orders_store_number_unique UNIQUE (store_id, number)');
        DB::statement('ALTER TABLE service_orders DROP CONSTRAINT IF EXISTS service_orders_number_year_check');
        DB::statement('ALTER TABLE service_orders DROP COLUMN IF EXISTS number_year');
    }
};
