<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-109: link em que o administrador de uma loja nova cria a propria senha. So o hash do codigo fica aqui; uso unico e
// prazo curto. Quem grava e le e o tecnocel_platform (o cadastro do Master); o tecnocel_app nao ve a tabela.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE login_activations (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                user_id bigint NOT NULL,
                token_hash char(64) NOT NULL,
                expires_at timestamptz NOT NULL,
                used_at timestamptz,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT login_activations_token_unique UNIQUE (token_hash),
                CONSTRAINT login_activations_hash_check CHECK (token_hash ~ '^[0-9a-f]{64}$'),
                CONSTRAINT login_activations_user_fk FOREIGN KEY (store_id, user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX login_activations_store_user_idx ON login_activations (store_id, user_id)');
        StoreRls::apply('login_activations');
        // Precedente: platform_store_links. O codigo do link acha a loja antes de existir contexto.
        DB::statement('CREATE POLICY platform_access ON login_activations TO tecnocel_platform USING (true) WITH CHECK (true)');
        DB::statement('GRANT SELECT, INSERT, DELETE ON login_activations TO tecnocel_platform');
        DB::statement('GRANT UPDATE (used_at) ON login_activations TO tecnocel_platform');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS login_activations');
    }
};
