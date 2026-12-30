<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-120: desconto na venda. unit_price e o preco cheio, discount_amount a parte do desconto daquela linha e amount o que
// o cliente paga. So acrescenta: as vendas antigas ficam com desconto zero e continuam validas (amount = preco x quantidade).
return new class extends Migration
{
    private const VENDA = [
        'store_id', 'kind', 'description', 'quantity', 'unit_price', 'amount', 'unit_cost', 'cost_amount', 'method', 'sold_at',
        'recorded_by_user_id', 'created_at', 'device_brand', 'device_model', 'device_condition', 'device_imei', 'device_color',
        'device_storage', 'stock_item_id', 'checkout_id', 'public_id', 'customer_id', 'device_type', 'card_machine_id', 'card_installments',
        'card_fee_payer', 'card_surcharge', 'card_fee', 'cash_tendered', 'credit_amount',
    ];

    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE store_sales
                ADD COLUMN discount_amount numeric(14,2) NOT NULL DEFAULT 0,
                DROP CONSTRAINT store_sales_amount_check,
                ADD CONSTRAINT store_sales_amount_check CHECK (amount = unit_price * quantity - discount_amount),
                ADD CONSTRAINT store_sales_discount_check CHECK (discount_amount >= 0 AND amount > 0)
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE store_checkouts
                ADD COLUMN discount_amount numeric(14,2) NOT NULL DEFAULT 0,
                ADD CONSTRAINT store_checkouts_discount_check CHECK (discount_amount >= 0)
            SQL);
        $this->vendaImutavel([...self::VENDA, 'discount_amount']);
    }

    /** Se ja houver venda com desconto, a regra antiga recusa a volta: desfazer apagaria o registro do desconto. */
    public function down(): void
    {
        $this->vendaImutavel(self::VENDA);
        DB::statement('ALTER TABLE store_checkouts DROP CONSTRAINT store_checkouts_discount_check, DROP COLUMN discount_amount');
        DB::statement('ALTER TABLE store_sales DROP CONSTRAINT store_sales_discount_check, DROP CONSTRAINT store_sales_amount_check, DROP COLUMN discount_amount');
        DB::statement('ALTER TABLE store_sales ADD CONSTRAINT store_sales_amount_check CHECK (amount = unit_price * quantity)');
    }

    /** @param  list<string>  $colunas */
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
