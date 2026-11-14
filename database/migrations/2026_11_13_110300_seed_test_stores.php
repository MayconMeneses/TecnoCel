<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Lojas fixas SOMENTE no banco de teste (tecnocel_test), como as tabelas-sonda: a aplicacao nao escreve em
// stores e a credencial do dono nao existe no contexto dos testes. 101 e 202 sao as lojas A e B da suite de
// RLS; 303 esta suspensa. O contador de identidade recomeca alto para nao colidir com lojas criadas em teste.
return new class extends Migration
{
    private function bancoDeTeste(): bool
    {
        return DB::connection()->getDatabaseName() === 'tecnocel_test';
    }

    public function up(): void
    {
        if (! $this->bancoDeTeste()) {
            return;
        }
        DB::statement(<<<'SQL'
            INSERT INTO stores (id, name, status, suspended_at, suspended_reason) OVERRIDING SYSTEM VALUE VALUES
                (101, 'Loja de teste A', 'active', NULL, NULL),
                (202, 'Loja de teste B', 'active', NULL, NULL),
                (303, 'Loja de teste suspensa', 'suspended', now(), 'fixture de teste')
            SQL);
        DB::statement('ALTER TABLE stores ALTER COLUMN id RESTART WITH 1000000');
    }

    public function down(): void
    {
        if ($this->bancoDeTeste()) {
            DB::statement('DELETE FROM stores WHERE id IN (101, 202, 303)');
        }
    }
};
