<?php

namespace App\Domain\Finance\Policies;

use App\Domain\Finance\Models\Payment;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;

/**
 * Pagamentos, estornos e ajustes da OS (PERMISSIONS_MATRIX secoes 3 e 5). Ver: service_order.view_values (o tecnico
 * nao ve valores). Receber: payment.record (ADM e ATD). Estornar: payment.refund; ajustar: financial_adjustment.record
 * (ADM). A senha recente (REAUTH) de estorno e ajuste e conferida nas Actions. Consulta so Permission.
 */
final class PaymentPolicy
{
    public function viewAny(User $ator, ServiceOrder $os): bool
    {
        return $ator->store_id === $os->store_id && $ator->hasPermission(Permission::ServiceOrderViewValues);
    }

    public function create(User $ator, ServiceOrder $os): bool
    {
        return $ator->store_id === $os->store_id && $ator->hasPermission(Permission::PaymentRecord);
    }

    public function refund(User $ator, Payment $alvo): bool
    {
        return $ator->store_id === $alvo->store_id && $ator->hasPermission(Permission::PaymentRefund);
    }

    public function adjust(User $ator, ServiceOrder $os): bool
    {
        return $ator->store_id === $os->store_id && $ator->hasPermission(Permission::FinancialAdjustmentRecord);
    }
}
