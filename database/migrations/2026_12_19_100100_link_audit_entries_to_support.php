<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Fase 4 (D-81, T-21): a Auditoria da loja mostra a entrada e a saida do suporte (assunto "support_session") e liga
// cada alteracao feita pelo usuario Suporte a sessao, de onde vem o e-mail de quem do suporte fez. So acrescenta.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE audit_entries DROP CONSTRAINT audit_entries_subject_check');
        DB::statement("ALTER TABLE audit_entries ADD CONSTRAINT audit_entries_subject_check CHECK (subject_type IN ('customer', 'stock_item', 'store_settings', 'recurring_expense', 'support_session'))");
        DB::statement('ALTER TABLE audit_entries ADD COLUMN support_session_id bigint NULL');
        DB::statement('ALTER TABLE audit_entries ADD CONSTRAINT audit_entries_support_fk FOREIGN KEY (store_id, support_session_id) REFERENCES support_sessions (store_id, id)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE audit_entries DROP CONSTRAINT IF EXISTS audit_entries_support_fk');
        DB::statement('ALTER TABLE audit_entries DROP COLUMN IF EXISTS support_session_id');
        DB::statement('ALTER TABLE audit_entries DROP CONSTRAINT audit_entries_subject_check');
        DB::statement("ALTER TABLE audit_entries ADD CONSTRAINT audit_entries_subject_check CHECK (subject_type IN ('customer', 'stock_item', 'store_settings', 'recurring_expense'))");
    }
};
