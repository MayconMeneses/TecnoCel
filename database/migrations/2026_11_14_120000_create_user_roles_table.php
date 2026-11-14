<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// user_roles (P1): papeis do usuario, com acumulo de funcoes (D-19). Sem tabelas roles/permissions: o mapa
// papel para permissoes fica em codigo. docs/database/01-plataforma-identidade.md. O app nao precisa de UPDATE.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE user_roles (
                store_id bigint NOT NULL,
                user_id bigint NOT NULL,
                role text NOT NULL,
                granted_by_user_id bigint NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                PRIMARY KEY (user_id, role),
                CONSTRAINT user_roles_role_check CHECK (role IN ('administrator', 'attendant', 'technician')),
                CONSTRAINT user_roles_user_fk FOREIGN KEY (store_id, user_id) REFERENCES users (store_id, id),
                CONSTRAINT user_roles_granted_by_fk FOREIGN KEY (store_id, granted_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX user_roles_store_role_idx ON user_roles (store_id, role)');

        StoreRls::apply('user_roles');

        DB::statement('GRANT SELECT, INSERT, DELETE ON user_roles TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS user_roles');
    }
};
