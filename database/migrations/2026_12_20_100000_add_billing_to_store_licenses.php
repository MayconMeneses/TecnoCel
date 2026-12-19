<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fase 5 (D-86): o resumo da mensalidade que o Master manda (tecnocel.billingSummary) fica junto da licença da loja.
 * So acrescenta colunas; a RLS, a politica e os grants do papel tecnocel_platform ja valem para a tabela inteira.
 * Coluna nula = o resumo ainda nao chegou: a loja nao e bloqueada (falha aberta, como a licenca).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE store_licenses
                ADD COLUMN billing_status varchar(30) NULL,
                ADD COLUMN billing_blocked boolean NULL,
                ADD COLUMN billing_amount numeric(14,2) NULL,
                ADD COLUMN billing_plan_key varchar(40) NULL,
                ADD COLUMN billing_plan_name varchar(80) NULL,
                ADD COLUMN billing_period_end timestamptz NULL,
                ADD COLUMN past_due_since timestamptz NULL,
                ADD COLUMN grace_ends_at timestamptz NULL,
                ADD COLUMN auto_billing boolean NOT NULL DEFAULT false,
                ADD COLUMN billing_fetched_at timestamptz NULL,
                ADD COLUMN billing_failure_at timestamptz NULL,
                ADD COLUMN billing_failure_code varchar(40) NULL,
                ADD CONSTRAINT store_licenses_billing_status_check CHECK (billing_status IS NULL OR billing_status ~ '^[a-z_]{1,30}$'),
                ADD CONSTRAINT store_licenses_billing_amount_check CHECK (billing_amount IS NULL OR billing_amount >= 0),
                ADD CONSTRAINT store_licenses_billing_plan_key_check CHECK (billing_plan_key IS NULL OR billing_plan_key ~ '^[a-z0-9_]{1,40}$')
            SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE store_licenses
                DROP COLUMN IF EXISTS billing_status, DROP COLUMN IF EXISTS billing_blocked, DROP COLUMN IF EXISTS billing_amount,
                DROP COLUMN IF EXISTS billing_plan_key, DROP COLUMN IF EXISTS billing_plan_name, DROP COLUMN IF EXISTS billing_period_end,
                DROP COLUMN IF EXISTS past_due_since, DROP COLUMN IF EXISTS grace_ends_at, DROP COLUMN IF EXISTS auto_billing,
                DROP COLUMN IF EXISTS billing_fetched_at, DROP COLUMN IF EXISTS billing_failure_at, DROP COLUMN IF EXISTS billing_failure_code
            SQL);
    }
};
