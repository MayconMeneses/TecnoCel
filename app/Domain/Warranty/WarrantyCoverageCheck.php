<?php

namespace App\Domain\Warranty;

use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Enums\WarrantyCoverage;
use App\Domain\Warranty\Models\WarrantyClaim;

/** A OS e retorno em garantia com cobertura decidida como coberta? Usada pelo motor, pela entrega e pela garantia. */
class WarrantyCoverageCheck
{
    public function isCovered(ServiceOrder $os): bool
    {
        if ($os->kind !== 'warranty_return') {
            return false;
        }

        return WarrantyClaim::query()->where('service_order_id', $os->id)->first()?->coverage === WarrantyCoverage::Covered;
    }
}
