<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Fase 3 (D-79 a D-84, T-20): ligacao loja <-> cliente do Master, licenca vinda do Master e nonces do cadastro
// assinado. O papel tecnocel_platform precisa existir (scripts/db/ensure-platform-role.sh); sem ele os GRANT falham
// e a migration para, de proposito. O tecnocel_app nao recebe nada aqui.
return new class extends Migration
{
    private const LOJA = ['platform_store_links', 'store_licenses'];

    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE platform_store_links (
                store_id bigint PRIMARY KEY REFERENCES stores (id),
                client_id bigint NOT NULL,
                api_key_encrypted text NOT NULL,
                admin_user_id bigint NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT platform_store_links_client_id_unique UNIQUE (client_id),
                CONSTRAINT platform_store_links_client_id_check CHECK (client_id > 0),
                CONSTRAINT platform_store_links_admin_fk FOREIGN KEY (store_id, admin_user_id) REFERENCES users (store_id, id)
            )
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE store_licenses (
                store_id bigint PRIMARY KEY REFERENCES stores (id),
                status varchar(20) NOT NULL,
                current_period_end timestamptz NULL,
                features jsonb NOT NULL DEFAULT '[]',
                fetched_at timestamptz NOT NULL,
                last_failure_at timestamptz NULL,
                last_failure_code varchar(40) NULL,
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT store_licenses_status_check CHECK (status ~ '^[a-z_]{1,20}$'),
                CONSTRAINT store_licenses_features_check CHECK (jsonb_typeof(features) = 'array')
            )
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE platform_request_nonces (
                nonce char(32) PRIMARY KEY,
                received_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT platform_request_nonces_hex_check CHECK (nonce ~ '^[0-9a-f]{32}$')
            )
            SQL);
        DB::statement('CREATE INDEX platform_request_nonces_received_idx ON platform_request_nonces (received_at)');

        foreach (self::LOJA as $tabela) {
            StoreRls::apply($tabela);
            // Precedente: lookup_read em users. O cadastro acha a loja pelo client_id antes de existir contexto.
            DB::statement("CREATE POLICY platform_access ON {$tabela} TO tecnocel_platform USING (true) WITH CHECK (true)");
            DB::statement("GRANT SELECT, INSERT, UPDATE ON {$tabela} TO tecnocel_platform");
        }
        DB::statement('GRANT SELECT, INSERT, DELETE ON platform_request_nonces TO tecnocel_platform');

        // Cadastro e reenvio (docs/PLATFORM_API.md 3.1): o resto passa pela RLS da loja (contexto na transacao).
        DB::statement('GRANT SELECT, INSERT ON stores TO tecnocel_platform');
        DB::statement('GRANT SELECT, INSERT ON users TO tecnocel_platform');
        DB::statement('GRANT UPDATE (password, password_must_change, updated_at) ON users TO tecnocel_platform');
        DB::statement('GRANT SELECT, INSERT ON user_roles TO tecnocel_platform');
        DB::statement('GRANT INSERT ON security_events TO tecnocel_platform');
    }

    public function down(): void
    {
        DB::statement('REVOKE ALL ON stores, users, user_roles, security_events FROM tecnocel_platform');
        DB::statement('DROP TABLE IF EXISTS platform_request_nonces');
        DB::statement('DROP TABLE IF EXISTS store_licenses');
        DB::statement('DROP TABLE IF EXISTS platform_store_links');
    }
};
