<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// store_settings (P1): configuracao por loja (DB-M04). Neste lote so os dados de identificacao e contato; os demais
// campos do documento (contador de OS, garantia, WhatsApp) entram nos lotes que os usam. A linha nasce no primeiro
// salvamento (upsert); ausente significa "nao configurado". trade_name e o nome fantasia editavel pelo administrador
// (stores.name e de plataforma e o app so le).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE store_settings (
                store_id bigint PRIMARY KEY REFERENCES stores (id),
                trade_name varchar(120) NULL,
                legal_name varchar(160) NULL,
                tax_id varchar(18) NULL,
                phone varchar(20) NULL,
                address varchar(300) NULL,
                updated_at timestamptz NOT NULL DEFAULT now(),
                updated_by_user_id bigint NULL,
                CONSTRAINT store_settings_trade_name_check CHECK (trade_name IS NULL OR char_length(trim(trade_name)) >= 2),
                CONSTRAINT store_settings_updated_by_fk FOREIGN KEY (store_id, updated_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);

        StoreRls::apply('store_settings');

        DB::statement('GRANT SELECT, INSERT, UPDATE ON store_settings TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS store_settings');
    }
};
