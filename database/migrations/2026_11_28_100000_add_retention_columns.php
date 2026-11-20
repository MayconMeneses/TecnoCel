<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-46: eliminacao automatica dos dados vencidos (politica da D-44).
// - service_order_attachments: a remocao sem usuario so vale com o motivo fixo 'retencao_automatica' (nenhum outro
//   caminho remove anonimamente); file_purged_at marca o arquivo apagado do disco (o job e idempotente).
// - whatsapp_messages: redacted_at marca o conteudo apagado; to_phone so fica nulo depois disso.
return new class extends Migration
{
    public const MOTIVO = 'retencao_automatica';

    public function up(): void
    {
        DB::statement('ALTER TABLE service_order_attachments DROP CONSTRAINT service_order_attachments_deleted_check');
        DB::statement(<<<'SQL'
            ALTER TABLE service_order_attachments ADD CONSTRAINT service_order_attachments_deleted_check CHECK (
                (deleted_at IS NULL AND deleted_by_user_id IS NULL AND deleted_reason IS NULL)
                OR (deleted_at IS NOT NULL AND deleted_reason IS NOT NULL AND char_length(trim(deleted_reason)) >= 1
                    AND (deleted_by_user_id IS NOT NULL OR deleted_reason = 'retencao_automatica'))
            )
            SQL);
        DB::statement('ALTER TABLE service_order_attachments ADD COLUMN file_purged_at timestamptz NULL');
        DB::statement('ALTER TABLE service_order_attachments ADD CONSTRAINT service_order_attachments_purged_check CHECK (file_purged_at IS NULL OR deleted_at IS NOT NULL)');
        DB::statement('GRANT UPDATE (file_purged_at) ON service_order_attachments TO tecnocel_app');

        DB::statement('ALTER TABLE whatsapp_messages ADD COLUMN redacted_at timestamptz NULL');
        DB::statement('ALTER TABLE whatsapp_messages ALTER COLUMN to_phone DROP NOT NULL');
        DB::statement('ALTER TABLE whatsapp_messages ADD CONSTRAINT whatsapp_messages_redacted_check CHECK (to_phone IS NOT NULL OR redacted_at IS NOT NULL)');
        DB::statement('CREATE INDEX whatsapp_messages_retention_idx ON whatsapp_messages (store_id, created_at) WHERE redacted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS whatsapp_messages_retention_idx');
        DB::statement('ALTER TABLE whatsapp_messages DROP CONSTRAINT whatsapp_messages_redacted_check');
        DB::statement("UPDATE whatsapp_messages SET to_phone = '+0000000000' WHERE to_phone IS NULL");
        DB::statement('ALTER TABLE whatsapp_messages ALTER COLUMN to_phone SET NOT NULL');
        DB::statement('ALTER TABLE whatsapp_messages DROP COLUMN redacted_at');

        DB::statement('REVOKE UPDATE (file_purged_at) ON service_order_attachments FROM tecnocel_app');
        DB::statement('ALTER TABLE service_order_attachments DROP CONSTRAINT service_order_attachments_purged_check');
        DB::statement('ALTER TABLE service_order_attachments DROP COLUMN file_purged_at');
        DB::statement('ALTER TABLE service_order_attachments DROP CONSTRAINT service_order_attachments_deleted_check');
        DB::statement(<<<'SQL'
            ALTER TABLE service_order_attachments ADD CONSTRAINT service_order_attachments_deleted_check CHECK (
                (deleted_at IS NULL AND deleted_by_user_id IS NULL AND deleted_reason IS NULL)
                OR (deleted_at IS NOT NULL AND deleted_by_user_id IS NOT NULL AND deleted_reason IS NOT NULL AND char_length(trim(deleted_reason)) >= 1)
            )
            SQL);
    }
};
