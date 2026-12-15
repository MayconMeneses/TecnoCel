<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-78: estorno de um recebimento de fiado lancado errado. Livro proprio, somente insercao, um estorno por recebimento
// (o valor e a forma sao os do recebimento, que nao muda). RLS e FK composta como nos outros livros.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE TABLE customer_debt_receipt_reversals (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                receipt_id bigint NOT NULL,
                reason text NOT NULL,
                recorded_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT customer_debt_receipt_reversals_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT customer_debt_receipt_reversals_receipt_unique UNIQUE (store_id, receipt_id),
                CONSTRAINT customer_debt_receipt_reversals_reason_check CHECK (char_length(reason) BETWEEN 5 AND 300),
                CONSTRAINT customer_debt_receipt_reversals_receipt_fk FOREIGN KEY (store_id, receipt_id) REFERENCES customer_debt_receipts (store_id, id),
                CONSTRAINT customer_debt_receipt_reversals_user_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id)
            )');
        DB::statement('CREATE INDEX customer_debt_receipt_reversals_created_idx ON customer_debt_receipt_reversals (store_id, created_at)');
        StoreRls::apply('customer_debt_receipt_reversals');
        DB::statement('GRANT SELECT, INSERT ON customer_debt_receipt_reversals TO tecnocel_app');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON customer_debt_receipt_reversals FROM tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS customer_debt_receipt_reversals');
    }
};
