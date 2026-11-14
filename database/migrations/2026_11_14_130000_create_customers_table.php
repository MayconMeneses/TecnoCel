<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// customers (P1): cadastro do cliente (secao 10 do prompt). Sem CPF, sem endereco, sem senha de aparelho (D-06).
// docs/database/02-clientes-comunicacao.md. Duplicidade de telefone: indice comum (nao unico); a aplicacao avisa
// e nao bloqueia, ate o dono decidir a regra "telefone unico por loja" (pendente).
// Sem DELETE para o app: a eliminacao futura e anonimizacao (anonymized_at).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE customers (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                public_id uuid NOT NULL DEFAULT gen_random_uuid(),
                name varchar(120) NOT NULL,
                phone varchar(20) NOT NULL,
                phone_digits varchar(15) NOT NULL,
                whatsapp_phone varchar(20) NULL,
                notes varchar(1000) NULL,
                created_by_user_id bigint NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                anonymized_at timestamptz NULL,
                CONSTRAINT customers_public_id_unique UNIQUE (public_id),
                CONSTRAINT customers_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT customers_name_check CHECK (char_length(trim(name)) >= 2),
                CONSTRAINT customers_phone_digits_check CHECK (phone_digits ~ '^[0-9]{10,15}$'),
                CONSTRAINT customers_whatsapp_check CHECK (whatsapp_phone IS NULL OR whatsapp_phone ~ '^\+[0-9]{10,15}$'),
                CONSTRAINT customers_created_by_fk FOREIGN KEY (store_id, created_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX customers_store_phone_idx ON customers (store_id, phone_digits)');
        DB::statement('CREATE INDEX customers_store_name_idx ON customers (store_id, lower(name) varchar_pattern_ops)');

        StoreRls::apply('customers');

        DB::statement('GRANT SELECT, INSERT, UPDATE ON customers TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS customers');
    }
};
