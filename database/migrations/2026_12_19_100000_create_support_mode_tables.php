<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Fase 4 (D-81, D-82, D-85, T-21): Modo Suporte. Cada loja ganha um usuario "Suporte" proprio (kind = 'support'),
// que nunca entra pelo login; a sessao aberta pelo Master e as liberacoes do administrador ficam por loja, com RLS.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users ADD COLUMN kind text NOT NULL DEFAULT 'staff'");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_kind_check CHECK (kind IN ('staff', 'support'))");
        DB::statement("CREATE UNIQUE INDEX users_one_support_per_store ON users (store_id) WHERE kind = 'support'");
        // Mesma funcao (dono, permissoes e SECURITY DEFINER mantidos): o usuario Suporte nao e achado pelo login.
        DB::statement($this->login("AND u.kind = 'staff'"));

        DB::statement(<<<'SQL'
            CREATE TABLE support_sessions (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                master_session_id bigint NOT NULL,
                support_user_id bigint NOT NULL,
                platform_admin_email varchar(254) NOT NULL,
                expires_at timestamptz NOT NULL,
                started_at timestamptz NOT NULL DEFAULT now(),
                ended_at timestamptz NULL,
                CONSTRAINT support_sessions_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT support_sessions_master_unique UNIQUE (store_id, master_session_id),
                CONSTRAINT support_sessions_master_check CHECK (master_session_id > 0),
                CONSTRAINT support_sessions_user_fk FOREIGN KEY (store_id, support_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX support_sessions_open_idx ON support_sessions (store_id, ended_at, expires_at)');

        DB::statement(<<<'SQL'
            CREATE TABLE support_grants (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                support_session_id bigint NOT NULL,
                area text NOT NULL,
                granted_by_user_id bigint NOT NULL,
                granted_at timestamptz NOT NULL DEFAULT now(),
                revoked_at timestamptz NULL,
                revoked_by_user_id bigint NULL,
                CONSTRAINT support_grants_area_check CHECK (area IN ('finance', 'customers', 'settings')),
                CONSTRAINT support_grants_session_fk FOREIGN KEY (store_id, support_session_id) REFERENCES support_sessions (store_id, id),
                CONSTRAINT support_grants_granted_by_fk FOREIGN KEY (store_id, granted_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT support_grants_revoked_by_fk FOREIGN KEY (store_id, revoked_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE UNIQUE INDEX support_grants_one_open ON support_grants (store_id, support_session_id, area) WHERE revoked_at IS NULL');

        foreach (['support_sessions', 'support_grants'] as $tabela) {
            StoreRls::apply($tabela);
            DB::statement("GRANT SELECT, INSERT, UPDATE ON {$tabela} TO tecnocel_app");
        }
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS support_grants');
        DB::statement('DROP TABLE IF EXISTS support_sessions');
        DB::statement($this->login(''));
        DB::statement('DROP INDEX IF EXISTS users_one_support_per_store');
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_kind_check');
        DB::statement('ALTER TABLE users DROP COLUMN IF EXISTS kind');
    }

    private function login(string $filtro): string
    {
        return <<<SQL
            CREATE OR REPLACE FUNCTION app_private.find_login_by_email(p_email text) RETURNS TABLE (user_id bigint, store_id bigint)
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS \$\$
                SELECT u.id, u.store_id FROM public.users u
                JOIN public.stores s ON s.id = u.store_id
                WHERE u.email = lower(p_email) AND u.status = 'active' AND s.status = 'active' {$filtro}
                LIMIT 1
            \$\$
            SQL;
    }
};
