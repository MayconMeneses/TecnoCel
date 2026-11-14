<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Tabela stores (padrao P3: plataforma, sem RLS, sem dado de cliente). D-01, DB-M01.
// Escopo do lote 1.2b: so a estrutura; criar/suspender/reativar lojas entra no lote 1.3.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE stores (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                name varchar(120) NOT NULL,
                status varchar(20) NOT NULL DEFAULT 'active',
                suspended_at timestamptz NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT stores_status_check CHECK (status IN ('active', 'suspended'))
            )
            SQL);
        // A aplicacao apenas le (docs/database/07, secao 2); escrita em stores e do papel dono (artisan).
        DB::statement('GRANT SELECT ON stores TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS stores');
    }
};
