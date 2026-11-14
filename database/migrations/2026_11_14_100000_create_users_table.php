<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// users (P1): contas dos funcionarios; um usuario, uma loja (D-07). docs/database/01-plataforma-identidade.md.
// e-mail unico GLOBAL (o login nao sabe a loja). Segredo TOTP e codigos de recuperacao sao cifrados pela aplicacao.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE users (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                name varchar(120) NOT NULL,
                email varchar(254) NOT NULL,
                password varchar(255) NOT NULL,
                status text NOT NULL DEFAULT 'active',
                password_must_change boolean NOT NULL DEFAULT false,
                two_factor_secret text NULL,
                two_factor_recovery_codes text NULL,
                two_factor_confirmed_at timestamptz NULL,
                last_login_at timestamptz NULL,
                remember_token varchar(100) NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT users_status_check CHECK (status IN ('active', 'inactive')),
                CONSTRAINT users_email_lower_check CHECK (email = lower(email)),
                CONSTRAINT users_email_unique UNIQUE (email),
                CONSTRAINT users_store_id_id_unique UNIQUE (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX users_store_status_idx ON users (store_id, status)');

        StoreRls::apply('users');

        // Leitura para a funcao de login (antes de existir contexto). A funcao pertence a tecnocel_owner, que a
        // FORCE RLS tambem filtra; esta politica vale so para esse papel e a funcao devolve apenas IDs.
        // O papel tecnocel_lookup do documento nao existe no banco provisionado (ver migration da lista de lojas).
        DB::statement('CREATE POLICY lookup_read ON users FOR SELECT TO tecnocel_owner USING (true)');

        DB::statement('GRANT SELECT, INSERT, UPDATE ON users TO tecnocel_app');

        DB::statement(<<<'SQL'
            CREATE FUNCTION app_private.find_login_by_email(p_email text) RETURNS TABLE (user_id bigint, store_id bigint)
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $$
                SELECT u.id, u.store_id FROM public.users u
                JOIN public.stores s ON s.id = u.store_id
                WHERE u.email = lower(p_email) AND u.status = 'active' AND s.status = 'active'
                LIMIT 1
            $$
            SQL);
        DB::statement('REVOKE ALL ON FUNCTION app_private.find_login_by_email(text) FROM PUBLIC');
        DB::statement('GRANT EXECUTE ON FUNCTION app_private.find_login_by_email(text) TO tecnocel_app');

        // security_events.user_id passa a ter FK composta (nula quando store_id ou user_id forem nulos).
        DB::statement('ALTER TABLE security_events ADD CONSTRAINT security_events_user_fk FOREIGN KEY (store_id, user_id) REFERENCES users (store_id, id)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE security_events DROP CONSTRAINT IF EXISTS security_events_user_fk');
        DB::statement('DROP FUNCTION IF EXISTS app_private.find_login_by_email(text)');
        DB::statement('DROP TABLE IF EXISTS users');
    }
};
