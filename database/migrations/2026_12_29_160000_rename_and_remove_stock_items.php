<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-117 e D-118: corrigir o nome e apagar o item do estoque. Os itens que ja existem nao mudam: a coluna nova nasce vazia.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE stock_items ADD COLUMN removed_at timestamptz NULL');
        DB::statement('ALTER TABLE stock_items ADD CONSTRAINT stock_items_removed_check CHECK (removed_at IS NULL OR archived_at IS NOT NULL)');
        DB::statement('GRANT UPDATE (name, removed_at) ON stock_items TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('REVOKE UPDATE (name) ON stock_items FROM tecnocel_app');
        DB::statement('ALTER TABLE stock_items DROP COLUMN removed_at');
    }
};
