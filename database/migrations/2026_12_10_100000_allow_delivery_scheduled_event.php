<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-77: novo tipo de evento da OS, "delivery_scheduled" (entrega marcada, remarcada ou desmarcada). So amplia o CHECK.
return new class extends Migration
{
    private const TIPOS = ['created', 'assigned', 'status_changed', 'diagnosis_saved', 'quote_sent', 'quote_approved', 'quote_refused', 'quote_revised', 'payment_recorded', 'refund_recorded', 'adjustment_recorded', 'cost_recorded', 'cost_voided', 'delivered', 'attachment_added', 'attachment_removed', 'warranty_claim_opened'];

    public function up(): void
    {
        $this->trocar([...self::TIPOS, 'delivery_scheduled']);
    }

    /** Falha se ja houver evento do tipo novo: o historico e imutavel e nao se apaga. */
    public function down(): void
    {
        $this->trocar(self::TIPOS);
    }

    /** @param  list<string>  $tipos */
    private function trocar(array $tipos): void
    {
        DB::statement('ALTER TABLE service_order_events DROP CONSTRAINT service_order_events_type_check');
        DB::statement("ALTER TABLE service_order_events ADD CONSTRAINT service_order_events_type_check CHECK (type IN ('".implode("', '", $tipos)."'))");
    }
};
