<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// whatsapp_accounts (P1): conexao Meta de cada loja (D-01; uma conta por loja na v1). docs/database/05-garantia-whatsapp.md.
// access_token e cifrado pela aplicacao (cast encrypted): a coluna guarda so o texto cifrado (SEC-M02).
// real_sending_enabled: segunda chave do envio real (D-09), por loja; desligada por padrao.
// Sem DELETE para o app. A leitura sem contexto de loja por phone_number_id e da funcao do lote 4.3.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE whatsapp_accounts (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                waba_id varchar(40) NOT NULL,
                phone_number_id varchar(40) NOT NULL,
                display_phone varchar(20) NULL,
                access_token text NOT NULL,
                token_expires_at timestamptz NULL,
                status text NOT NULL DEFAULT 'connecting',
                quality_rating text NOT NULL DEFAULT 'unknown',
                messaging_limit varchar(30) NULL,
                real_sending_enabled boolean NOT NULL DEFAULT false,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT whatsapp_accounts_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT whatsapp_accounts_store_unique UNIQUE (store_id),
                CONSTRAINT whatsapp_accounts_phone_number_id_unique UNIQUE (phone_number_id),
                CONSTRAINT whatsapp_accounts_waba_id_check CHECK (waba_id ~ '^[0-9]{5,40}$'),
                CONSTRAINT whatsapp_accounts_phone_number_id_check CHECK (phone_number_id ~ '^[0-9]{5,40}$'),
                CONSTRAINT whatsapp_accounts_token_check CHECK (char_length(access_token) > 0),
                CONSTRAINT whatsapp_accounts_status_check CHECK (status IN ('connecting', 'active', 'reconnection_required', 'suspended')),
                CONSTRAINT whatsapp_accounts_quality_check CHECK (quality_rating IN ('green', 'yellow', 'red', 'unknown'))
            )
            SQL);

        StoreRls::apply('whatsapp_accounts');

        DB::statement('GRANT SELECT, INSERT, UPDATE ON whatsapp_accounts TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS whatsapp_accounts');
    }
};
