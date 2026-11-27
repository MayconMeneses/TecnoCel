<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-61: escolha de tipo, marca, modelo e armazenamento do aparelho. A lista pronta fica no codigo (App\Domain\Devices\
// Catalog); device_models guarda so os modelos e capacidades que a loja acrescentou, por loja e com RLS. Venda, estoque
// e OS continuam gravando marca, modelo e armazenamento como texto (o catalogo so sugere) e ganham o tipo do aparelho.
// A OS ganha o armazenamento. Colunas novas sao nulas: as linhas antigas ficam como estao, sem UPDATE.
return new class extends Migration
{
    private const TIPOS = "('phone', 'tablet', 'watch', 'audio')";

    private const VENDA = ['store_id', 'kind', 'description', 'quantity', 'unit_price', 'amount', 'unit_cost', 'cost_amount', 'method', 'sold_at', 'recorded_by_user_id', 'created_at', 'device_brand', 'device_model', 'device_condition', 'device_imei', 'device_color', 'device_storage', 'stock_item_id', 'checkout_id', 'public_id', 'customer_id'];

    public function up(): void
    {
        DB::statement('CREATE TABLE device_models (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                type text NOT NULL,
                brand varchar(60) NOT NULL,
                model varchar(80) NOT NULL,
                storages jsonb NOT NULL DEFAULT \'[]\'::jsonb,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT device_models_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT device_models_type_check CHECK (type IN '.self::TIPOS.'),
                CONSTRAINT device_models_brand_check CHECK (char_length(trim(brand)) >= 2),
                CONSTRAINT device_models_model_check CHECK (char_length(trim(model)) >= 1),
                CONSTRAINT device_models_storages_check CHECK (jsonb_typeof(storages) = \'array\' AND jsonb_array_length(storages) <= 20)
            )');
        DB::statement('CREATE UNIQUE INDEX device_models_unique ON device_models (store_id, type, lower(brand), lower(model))');
        StoreRls::apply('device_models');
        DB::statement('GRANT SELECT, INSERT ON device_models TO tecnocel_app');
        DB::statement('GRANT UPDATE (storages) ON device_models TO tecnocel_app');
        DB::statement('REVOKE DELETE, TRUNCATE ON device_models FROM tecnocel_app');

        foreach (['store_sales', 'stock_items'] as $tabela) {
            DB::statement("ALTER TABLE {$tabela} ADD COLUMN device_type text NULL, ADD CONSTRAINT {$tabela}_device_type_check CHECK (device_type IS NULL OR (kind = 'device' AND device_type IN ".self::TIPOS.'))');
        }
        DB::statement('ALTER TABLE service_orders ADD COLUMN device_type text NULL, ADD COLUMN device_storage varchar(20) NULL, ADD CONSTRAINT service_orders_device_type_check CHECK (device_type IS NULL OR device_type IN '.self::TIPOS.')');
        $this->vendaImutavel([...self::VENDA, 'device_type']);
    }

    public function down(): void
    {
        $this->vendaImutavel(self::VENDA);
        DB::statement('ALTER TABLE service_orders DROP CONSTRAINT IF EXISTS service_orders_device_type_check, DROP COLUMN IF EXISTS device_storage, DROP COLUMN IF EXISTS device_type');
        foreach (['store_sales', 'stock_items'] as $tabela) {
            DB::statement("ALTER TABLE {$tabela} DROP CONSTRAINT IF EXISTS {$tabela}_device_type_check, DROP COLUMN IF EXISTS device_type");
        }
        DB::statement('DROP TABLE IF EXISTS device_models');
    }

    /**
     * Recria o gatilho da venda (D-42, D-50, D-53, D-56) com as colunas que nunca mudam depois de gravadas.
     *
     * @param  list<string>  $colunas
     */
    private function vendaImutavel(array $colunas): void
    {
        $novo = 'NEW.'.implode(', NEW.', $colunas);
        $velho = 'OLD.'.implode(', OLD.', $colunas);
        DB::statement(<<<SQL
            CREATE OR REPLACE FUNCTION tg_store_sales_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS \$\$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'venda nao pode ser apagada; anule (id %)', OLD.id;
                END IF;
                IF OLD.voided_at IS NOT NULL THEN
                    RAISE EXCEPTION 'venda ja anulada nao muda (id %)', OLD.id;
                END IF;
                IF ({$novo}) IS DISTINCT FROM ({$velho}) THEN
                    RAISE EXCEPTION 'venda e somente insercao: so a anulacao muda (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END \$\$
            SQL);
    }
};
