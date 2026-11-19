<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Lote 4.4 (REQ-034, REQ-039, D-09): a mensagem de pos-venda aponta a tarefa que a gerou (uma mensagem por tarefa) e a
// loja ganha o interruptor do pos-venda automatico, DESLIGADO por padrao (so liga depois de confirmar o custo, D-09).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE whatsapp_messages ADD COLUMN follow_up_id bigint NULL');
        DB::statement('ALTER TABLE whatsapp_messages ADD CONSTRAINT whatsapp_messages_follow_up_fk FOREIGN KEY (store_id, follow_up_id) REFERENCES customer_follow_ups (store_id, id)');
        DB::statement('CREATE UNIQUE INDEX whatsapp_messages_follow_up_unique ON whatsapp_messages (store_id, follow_up_id) WHERE follow_up_id IS NOT NULL');
        DB::statement('ALTER TABLE store_settings ADD COLUMN whatsapp_after_sales_enabled boolean NOT NULL DEFAULT false');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE store_settings DROP COLUMN IF EXISTS whatsapp_after_sales_enabled');
        DB::statement('DROP INDEX IF EXISTS whatsapp_messages_follow_up_unique');
        DB::statement('ALTER TABLE whatsapp_messages DROP CONSTRAINT IF EXISTS whatsapp_messages_follow_up_fk');
        DB::statement('ALTER TABLE whatsapp_messages DROP COLUMN IF EXISTS follow_up_id');
    }
};
