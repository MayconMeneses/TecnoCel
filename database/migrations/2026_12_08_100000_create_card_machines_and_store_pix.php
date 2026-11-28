<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-67: maquininhas da loja com a taxa do debito e a de cada parcela do credito (1x a 12x), em pontos-base (509 =
// 5,09%), e os dados do Pix da loja (chave, nome e cidade do recebedor) para gerar o QR com o valor de cada venda.
// Por loja, com RLS. A taxa nao se atualiza sozinha: rates_reviewed_at guarda a ultima revisao feita pela loja.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE card_machines (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                public_id uuid NOT NULL,
                nickname varchar(60) NOT NULL,
                provider varchar(60) NOT NULL,
                model varchar(60) NULL,
                debit_rate_bp integer NULL,
                credit_rates jsonb NOT NULL,
                active boolean NOT NULL DEFAULT true,
                rates_reviewed_at timestamptz NOT NULL DEFAULT now(),
                updated_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT card_machines_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT card_machines_public_id_unique UNIQUE (public_id),
                CONSTRAINT card_machines_nickname_check CHECK (char_length(trim(nickname)) >= 2),
                CONSTRAINT card_machines_provider_check CHECK (char_length(trim(provider)) >= 2),
                CONSTRAINT card_machines_debit_check CHECK (debit_rate_bp IS NULL OR debit_rate_bp BETWEEN 0 AND 4999),
                CONSTRAINT card_machines_credit_check CHECK (jsonb_typeof(credit_rates) = 'array' AND jsonb_array_length(credit_rates) = 12),
                CONSTRAINT card_machines_updater_fk FOREIGN KEY (store_id, updated_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE UNIQUE INDEX card_machines_nickname_unique ON card_machines (store_id, lower(nickname))');
        StoreRls::apply('card_machines');
        DB::statement('GRANT SELECT, INSERT ON card_machines TO tecnocel_app');
        DB::statement('GRANT UPDATE (nickname, provider, model, debit_rate_bp, credit_rates, active, rates_reviewed_at, updated_by_user_id, updated_at) ON card_machines TO tecnocel_app');
        DB::statement('REVOKE DELETE, TRUNCATE ON card_machines FROM tecnocel_app');

        DB::statement(<<<'SQL'
            ALTER TABLE store_settings
                ADD COLUMN pix_key varchar(77) NULL,
                ADD COLUMN pix_merchant_name varchar(25) NULL,
                ADD COLUMN pix_merchant_city varchar(15) NULL,
                ADD CONSTRAINT store_settings_pix_complete_check CHECK (
                    (pix_key IS NULL AND pix_merchant_name IS NULL AND pix_merchant_city IS NULL)
                    OR (pix_key IS NOT NULL AND pix_merchant_name IS NOT NULL AND pix_merchant_city IS NOT NULL))
            SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE store_settings DROP CONSTRAINT IF EXISTS store_settings_pix_complete_check, DROP COLUMN IF EXISTS pix_key, DROP COLUMN IF EXISTS pix_merchant_name, DROP COLUMN IF EXISTS pix_merchant_city');
        DB::statement('DROP TABLE IF EXISTS card_machines');
    }
};
