<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// service_order_quote_items (P1 + gatilho): servicos e pecas de uma versao do orcamento. line_total e coluna gerada
// (aritmetica exata do banco). So se escreve em versao em rascunho (gatilho na migration 2026_11_19_100200).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE service_order_quote_items (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                quote_version_id bigint NOT NULL,
                position smallint NOT NULL,
                kind text NOT NULL,
                description varchar(200) NOT NULL,
                quantity integer NOT NULL,
                unit_price numeric(14,2) NOT NULL,
                line_total numeric(14,2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
                warranty_extra_days integer NOT NULL DEFAULT 0,
                CONSTRAINT quote_items_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT quote_items_position_unique UNIQUE (quote_version_id, position),
                CONSTRAINT quote_items_position_check CHECK (position > 0 AND position <= 50),
                CONSTRAINT quote_items_kind_check CHECK (kind IN ('service', 'part')),
                CONSTRAINT quote_items_description_check CHECK (char_length(trim(description)) >= 2),
                CONSTRAINT quote_items_quantity_check CHECK (quantity BETWEEN 1 AND 1000),
                CONSTRAINT quote_items_unit_price_check CHECK (unit_price BETWEEN 0 AND 100000.00),
                CONSTRAINT quote_items_warranty_check CHECK (warranty_extra_days BETWEEN 0 AND 3650),
                CONSTRAINT quote_items_version_fk FOREIGN KEY (store_id, quote_version_id) REFERENCES service_order_quote_versions (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX quote_items_version_idx ON service_order_quote_items (store_id, quote_version_id)');

        StoreRls::apply('service_order_quote_items');

        // O rascunho se reescreve trocando os itens: o app precisa de DELETE; o gatilho barra em versao nao rascunho.
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON service_order_quote_items TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS service_order_quote_items');
    }
};
