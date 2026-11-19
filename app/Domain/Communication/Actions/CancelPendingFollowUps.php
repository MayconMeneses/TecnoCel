<?php

namespace App\Domain\Communication\Actions;

use App\Domain\Communication\Models\CustomerFollowUp;
use Illuminate\Support\Carbon;

/** Cancela o pos-venda ainda pendente de um cliente, com motivo (revogacao ou opt-out). Chamar dentro da transacao. */
class CancelPendingFollowUps
{
    public function handle(int $customerId, string $motivo): int
    {
        return CustomerFollowUp::query()->where('customer_id', $customerId)->where('status', 'pending')
            ->update(['status' => 'cancelled', 'cancel_reason' => $motivo, 'updated_at' => Carbon::now()->format('Y-m-d H:i:sP')]);
    }
}
