<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-89: foto opcional do item do estoque. A imagem fica no disco de anexos; a coluna guarda so a versao (12 hex do
// sha256 da imagem gravada), nula = sem foto. Ela vai no endereco da foto, para o navegador nao mostrar a antiga.
// O tecnocel_app so altera colunas liberadas uma a uma (D-50): esta entra na lista.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE stock_items ADD COLUMN photo_version varchar(16) NULL');
        DB::statement('GRANT UPDATE (photo_version) ON stock_items TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('REVOKE UPDATE (photo_version) ON stock_items FROM tecnocel_app');
        DB::statement('ALTER TABLE stock_items DROP COLUMN IF EXISTS photo_version');
    }
};
