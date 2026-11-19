<?php

namespace App\Domain\Warranty\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Settings\Models\StoreSettings;
use App\Domain\Warranty\Models\Warranty;
use App\Domain\Warranty\WarrantyCoverageCheck;

/**
 * Registra o termo de garantia na entrega (lote 3.4, ponto de extensao do lote 2.8). Chamada pela Action de entrega,
 * na mesma transacao. So OS consertada e entregue (D-02: sem conserto nao ha garantia). Repetir nao duplica.
 */
class IssueWarranty
{
    public function __construct(private readonly WarrantyCoverageCheck $cobertura) {}

    public function handle(User $ator, ServiceOrder $os): ?Warranty
    {
        // Retorno coberto nao gera garantia ate a decisao do dono sobre "garantia sobre garantia" (G-25); o retorno nao
        // coberto e conserto pago comum e gera.
        if ($os->status !== ServiceOrderStatus::Delivered || $os->outcome !== ServiceOrderOutcome::Repaired || $this->cobertura->isCovered($os)) {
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
