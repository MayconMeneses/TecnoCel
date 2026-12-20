<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-87: tela "Logo da sua loja" no primeiro acesso do administrador. Guarda quando a pessoa ja passou por ela
// ("Agora nao", "Continuar" ou logotipo salvo nela); nulo = ainda nao viu. Sem preenchimento retroativo: quem ja usa o
// sistema ve a tela uma vez. O tecnocel_app ja tem UPDATE na tabela inteira.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users ADD COLUMN logo_prompt_seen_at timestamptz NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP COLUMN IF EXISTS logo_prompt_seen_at');
    }
};
