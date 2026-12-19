<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Fase 4 (D-85, T-21): o movimento de estoque feito pelo suporte guarda a sessao, para o livro mostrar o e-mail de quem
// fez. Aditiva: coluna opcional com FK composta pela loja.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE stock_movements ADD COLUMN support_session_id bigint NULL');
        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_support_session_fk FOREIGN KEY (store_id, support_session_id) REFERENCES support_sessions (store_id, id)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE stock_movements DROP CONSTRAINT IF EXISTS stock_movements_support_session_fk');
        DB::statement('ALTER TABLE stock_movements DROP COLUMN IF EXISTS support_session_id');
    }
};
