<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// whatsapp_templates (P1): estado dos templates da conta de cada loja; o envio exige APPROVED (secao 17.1 passo 5).
// Um template APPROVED por finalidade e conta (indice unico parcial). Sem DELETE para o app.
// docs/database/05-garantia-whatsapp.md.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE whatsapp_templates (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                whatsapp_account_id bigint NOT NULL,
                purpose text NOT NULL,
                meta_name varchar(512) NOT NULL,
                language varchar(10) NOT NULL DEFAULT 'pt_BR',
                category text NOT NULL,
                status text NOT NULL DEFAULT 'PENDING',
                meta_template_id varchar(40) NULL,
                rejected_reason varchar(300) NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT whatsapp_templates_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT whatsapp_templates_name_unique UNIQUE (store_id, whatsapp_account_id, meta_name, language),
                CONSTRAINT whatsapp_templates_account_fk FOREIGN KEY (store_id, whatsapp_account_id) REFERENCES whatsapp_accounts (store_id, id),
                CONSTRAINT whatsapp_templates_purpose_check CHECK (purpose IN ('quote_ready', 'device_ready', 'after_sales')),
                CONSTRAINT whatsapp_templates_name_check CHECK (meta_name ~ '^[a-z0-9_]+$'),
                CONSTRAINT whatsapp_templates_language_check CHECK (language ~ '^[a-z]{2}(_[A-Z]{2})?$'),
                CONSTRAINT whatsapp_templates_category_check CHECK (category IN ('UTILITY', 'MARKETING', 'AUTHENTICATION')),
                CONSTRAINT whatsapp_templates_status_check CHECK (status IN ('PENDING', 'APPROVED', 'REJECTED', 'PAUSED'))
            )
            SQL);
        DB::statement("CREATE UNIQUE INDEX whatsapp_templates_one_approved_idx ON whatsapp_templates (store_id, whatsapp_account_id, purpose) WHERE status = 'APPROVED'");

        StoreRls::apply('whatsapp_templates');

        DB::statement('GRANT SELECT, INSERT, UPDATE ON whatsapp_templates TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS whatsapp_templates');
    }
};
