<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Lote 1.3: completa stores (docs/database/01-plataforma-identidade.md): motivo da suspensao, coerencia
// status/suspended_at e nome unico sem diferenciar maiusculas. Continua P3: sem RLS e sem dado de cliente.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE stores ADD COLUMN suspended_reason varchar(300) NULL');
        DB::statement("ALTER TABLE stores ADD CONSTRAINT stores_suspension_consistent CHECK ((status = 'suspended') = (suspended_at IS NOT NULL))");
        DB::statement("ALTER TABLE stores ADD CONSTRAINT stores_suspended_reason_check CHECK (status <> 'suspended' OR (suspended_reason IS NOT NULL AND char_length(btrim(suspended_reason)) > 0))");
        DB::statement('ALTER TABLE stores ADD CONSTRAINT stores_name_not_blank CHECK (char_length(btrim(name)) > 0)');
        DB::statement('CREATE UNIQUE INDEX stores_name_lower_unique ON stores (lower(name))');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS stores_name_lower_unique');
        DB::statement('ALTER TABLE stores DROP CONSTRAINT IF EXISTS stores_name_not_blank');
        DB::statement('ALTER TABLE stores DROP CONSTRAINT IF EXISTS stores_suspended_reason_check');
        DB::statement('ALTER TABLE stores DROP CONSTRAINT IF EXISTS stores_suspension_consistent');
        DB::statement('ALTER TABLE stores DROP COLUMN IF EXISTS suspended_reason');
    }
};
