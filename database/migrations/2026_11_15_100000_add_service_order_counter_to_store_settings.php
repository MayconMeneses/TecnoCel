<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Contador do protocolo de OS por loja (OS-M01, DB-M02): docs/database/03-ordens-servico.md, coluna number
// "vindo de store_settings". A linha de store_settings pode nascer pelo contador (insertOrIgnore) antes de a
// loja salvar seus dados; os demais campos continuam anulaveis. O proximo numero e reservado com lock de linha.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE store_settings ADD COLUMN last_service_order_number bigint NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE store_settings ADD CONSTRAINT store_settings_last_os_number_check CHECK (last_service_order_number >= 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE store_settings DROP CONSTRAINT IF EXISTS store_settings_last_os_number_check');
        DB::statement('ALTER TABLE store_settings DROP COLUMN IF EXISTS last_service_order_number');
    }
};
