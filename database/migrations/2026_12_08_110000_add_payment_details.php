<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-67: detalhes do pagamento ao lado do valor, sem mudar o que conta como faturamento (D-04, D-17). O valor da venda e
// do pagamento continua o preco; maquininha, parcelas, quem pagou o juros, acrescimo pago pelo cliente e taxa estimada
// (cartao) e o valor entregue (dinheiro, para o troco) ficam em colunas proprias, calculadas no servidor pela Action.
// Linhas antigas ficam nulas, sem UPDATE. Venda e checkout: colunas novas entram na trava de somente insercao.
return new class extends Migration
{
    private const VENDA = ['store_id', 'kind', 'description', 'quantity', 'unit_price', 'amount', 'unit_cost', 'cost_amount', 'method', 'sold_at', 'recorded_by_user_id', 'created_at', 'device_brand', 'device_model', 'device_condition', 'device_imei', 'device_color', 'device_storage', 'stock_item_id', 'checkout_id', 'public_id', 'customer_id', 'device_type'];

    private const NOVAS = ['card_machine_id', 'card_installments', 'card_fee_payer', 'card_surcharge', 'card_fee', 'cash_tendered'];

    public function up(): void
    {
        foreach (['store_sales', 'store_checkouts', 'payments'] as $tabela) {
            DB::statement(<<<SQL
                ALTER TABLE {$tabela}
                    ADD COLUMN card_machine_id bigint NULL,
                    ADD COLUMN card_installments smallint NULL,
                    ADD COLUMN card_fee_payer text NULL,
                    ADD COLUMN card_surcharge numeric(14,2) NULL,
                    ADD COLUMN card_fee numeric(14,2) NULL,
                    ADD COLUMN cash_tendered numeric(14,2) NULL,
                    ADD CONSTRAINT {$tabela}_card_machine_fk FOREIGN KEY (store_id, card_machine_id) REFERENCES card_machines (store_id, id),
                    ADD CONSTRAINT {$tabela}_card_details_check CHECK (
                        (card_machine_id IS NULL AND card_installments IS NULL AND card_fee_payer IS NULL AND card_surcharge IS NULL AND card_fee IS NULL)
                        OR (method IN ('credit_card', 'debit_card') AND card_machine_id IS NOT NULL AND card_installments BETWEEN 1 AND 12
                            AND card_fee_payer IN ('customer', 'store') AND card_surcharge >= 0 AND card_fee >= 0
                            AND (method = 'credit_card' OR card_installments = 1))),
                    ADD CONSTRAINT {$tabela}_cash_tendered_check CHECK (cash_tendered IS NULL OR (method = 'cash' AND cash_tendered >= 0))
                SQL);
        }
        $this->vendaImutavel([...self::VENDA, ...self::NOVAS]);
    }

    public function down(): void
    {
        $this->vendaImutavel(self::VENDA);
        foreach (['store_sales', 'store_checkouts', 'payments'] as $tabela) {
            DB::statement("ALTER TABLE {$tabela} DROP CONSTRAINT IF EXISTS {$tabela}_card_machine_fk, DROP CONSTRAINT IF EXISTS {$tabela}_card_details_check, DROP CONSTRAINT IF EXISTS {$tabela}_cash_tendered_check, DROP COLUMN IF EXISTS card_machine_id, DROP COLUMN IF EXISTS card_installments, DROP COLUMN IF EXISTS card_fee_payer, DROP COLUMN IF EXISTS card_surcharge, DROP COLUMN IF EXISTS card_fee, DROP COLUMN IF EXISTS cash_tendered");
        }
    }

    /**
     * Recria o gatilho da venda (D-42 a D-61) com as colunas que nunca mudam depois de gravadas.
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
