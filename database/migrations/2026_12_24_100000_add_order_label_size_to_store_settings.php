<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-104: etiqueta com QR Code para colar no aparelho. Recurso opcional: NULL = desligado; com valor, e o tamanho (mm) da
// etiqueta da impressora da loja (LabelSize).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE store_settings ADD COLUMN order_label_size varchar(8)
            CONSTRAINT store_settings_order_label_size_check CHECK (order_label_size IN ('40x25', '50x30', '60x40'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE store_settings DROP COLUMN order_label_size');
    }
};
