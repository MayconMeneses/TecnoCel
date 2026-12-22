<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-96 (T-24): o e-mail de login continua proibido em duas lojas, a nao ser que o Master libere para aquela loja (um
// dono com mais de uma loja). A liberacao so e gravada pelo tecnocel_platform; o tecnocel_app nem a ve. Quem decide e
// um gatilho no banco: o app nao enxerga usuario de outra loja e nao pode se liberar sozinho.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE login_email_releases (
                store_id bigint NOT NULL REFERENCES stores (id),
                email varchar(254) NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT login_email_releases_pk PRIMARY KEY (store_id, email),
                CONSTRAINT login_email_releases_lower_check CHECK (email = lower(email))
            )
            SQL);
        StoreRls::apply('login_email_releases');
        DB::statement('GRANT SELECT, INSERT ON login_email_releases TO tecnocel_platform');

        // O nome users_email_unique segue no erro (23505): o app e o cadastro do Master ja o tratam como "ja em uso".
        DB::statement(<<<'SQL'
            CREATE FUNCTION app_private.check_login_email() RETURNS trigger
            LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $$
            BEGIN
                PERFORM pg_advisory_xact_lock(hashtextextended('login_email:' || NEW.email, 0));
                IF EXISTS (SELECT 1 FROM public.users u WHERE u.email = NEW.email AND u.store_id <> NEW.store_id)
                    AND NOT EXISTS (SELECT 1 FROM public.login_email_releases r WHERE r.store_id = NEW.store_id AND r.email = NEW.email) THEN
                    RAISE EXCEPTION 'users_email_unique: e-mail de login ja usado em outra loja'
                        USING ERRCODE = 'unique_violation', CONSTRAINT = 'users_email_unique', TABLE = 'users';
                END IF;
                RETURN NEW;
            END
            $$
            SQL);
        DB::statement('REVOKE ALL ON FUNCTION app_private.check_login_email() FROM PUBLIC');
        DB::statement('ALTER TABLE users ADD CONSTRAINT users_store_email_unique UNIQUE (store_id, email)');
        DB::statement('CREATE INDEX users_email_idx ON users (email)');
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_email_unique');
        DB::statement('CREATE TRIGGER users_check_login_email BEFORE INSERT OR UPDATE OF email, store_id ON users
            FOR EACH ROW EXECUTE FUNCTION app_private.check_login_email()');
        DB::statement($this->login('ORDER BY u.id LIMIT 20'));
    }

    public function down(): void
    {
        DB::statement($this->login('LIMIT 1'));
        DB::statement('DROP TRIGGER IF EXISTS users_check_login_email ON users');
        DB::statement('DROP FUNCTION IF EXISTS app_private.check_login_email()');
        // Falha de proposito se houver e-mail repetido: a volta nao pode escolher qual usuario perde o acesso.
        DB::statement('ALTER TABLE users ADD CONSTRAINT users_email_unique UNIQUE (email)');
        DB::statement('DROP INDEX IF EXISTS users_email_idx');
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_store_email_unique');
        DB::statement('DROP TABLE IF EXISTS login_email_releases');
    }

    /** Uma linha por loja ativa em que o e-mail entra; so o usuario de equipe (D-81: o Suporte entra pelo link). */
    private function login(string $fim): string
    {
        return <<<SQL
            CREATE OR REPLACE FUNCTION app_private.find_login_by_email(p_email text) RETURNS TABLE (user_id bigint, store_id bigint)
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS \$\$
                SELECT u.id, u.store_id FROM public.users u
                JOIN public.stores s ON s.id = u.store_id
                WHERE u.email = lower(p_email) AND u.status = 'active' AND s.status = 'active' AND u.kind = 'staff'
                {$fim}
            \$\$
            SQL;
    }
};
