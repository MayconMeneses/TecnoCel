<?php

namespace App\Domain\ServiceOrders\Tracking;

use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Support\Carbon;

/** Ate quando o link de acompanhamento abre (D-99): enquanto a OS anda e por 30 dias depois da entrega ou do cancelamento. */
final class TrackingValidity
{
    public const DAYS_AFTER_CLOSED = 30;

    public static function closed(ServiceOrder $os): bool
    {
        return in_array($os->status, [ServiceOrderStatus::Delivered, ServiceOrderStatus::Cancelled], true);
    }

    public static function open(ServiceOrder $os): bool
    {
        if ($os->customer->anonymized_at !== null) {
            return false;
        }
        if (! self::closed($os)) {
            return true;
        }
        $fim = $os->status === ServiceOrderStatus::Delivered ? $os->delivered_at : self::cancelledAt($os);

        return $fim !== null && $fim->copy()->addDays(self::DAYS_AFTER_CLOSED)->isAfter(Carbon::now());
    }

    /** Pelo historico, que nao muda: gravar algo na OS depois do cancelamento nao pode reabrir o link. */
    private static function cancelledAt(ServiceOrder $os): ?Carbon
    {
        $quando = ServiceOrderEvent::query()->where('service_order_id', $os->id)->where('action', ServiceOrderTransition::Cancel->value)->max('occurred_at');

        return is_string($quando) ? Carbon::parse($quando) : null;
    }
}
