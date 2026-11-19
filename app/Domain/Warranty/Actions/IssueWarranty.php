<?php

namespace App\Domain\Warranty\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Settings\Models\StoreSettings;
use App\Domain\Warranty\Models\Warranty;

/**
 * Registra o termo de garantia na entrega (lote 3.4, ponto de extensao do lote 2.8). Chamada pela Action de entrega,
 * na mesma transacao. So OS consertada e entregue (D-02: sem conserto nao ha garantia). Retorno em garantia nao gera
 * nova garantia ate a decisao do dono sobre "garantia sobre garantia" (docs/database/05). Repetir nao duplica.
 */
class IssueWarranty
{
    public function handle(User $ator, ServiceOrder $os): ?Warranty
    {
        if ($os->status !== ServiceOrderStatus::Delivered || $os->outcome !== ServiceOrderOutcome::Repaired || $os->kind !== 'standard') {
            return null;
        }
        $existente = Warranty::query()->where('service_order_id', $os->id)->first();
        if ($existente !== null) {
            return $existente;
        }
        $loja = StoreSettings::query()->first();

        $garantia = (new Warranty)->forceFill([
            'store_id' => $os->store_id,
            'service_order_id' => $os->id,
            'contractual_extra_days' => (int) ($loja->contractual_warranty_days ?? 0),
            'terms_version' => (int) ($loja->warranty_terms_version ?? 1),
            'terms_text' => $loja?->warranty_terms_text,
            'created_by_user_id' => $ator->id,
        ]);
        $garantia->save();

        return $garantia->refresh();
    }
}
