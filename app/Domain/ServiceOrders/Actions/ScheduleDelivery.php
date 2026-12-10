<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\DeliverySlot;
use App\Domain\ServiceOrders\Enums\ServiceOrderEventType;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Marca, remarca ou desmarca (dia vazio) a entrega combinada (D-77). So OS aberta da propria loja; versao otimista e
 * evento "delivery_scheduled" no historico. Sem mudanca, nada e gravado.
 */
final class ScheduleDelivery
{
    public function handle(User $ator, int $orderId, string $data, string $hora, int $expectedVersion): ServiceOrder
    {
        $data = trim($data);
        $hora = trim($hora);
        $momento = null;
        if ($data === '' && $hora !== '') {
            throw ValidationException::withMessages(['date' => 'Informe o dia da entrega.']);
        }
        if ($data !== '') {
            $momento = DeliverySlot::parse($data, $hora);
            if ($momento === null) {
                throw ValidationException::withMessages(['date' => 'Informe um dia e uma hora que ainda não passaram, até dois anos à frente.']);
            }
        }

        return DB::transaction(function () use ($ator, $orderId, $momento, $expectedVersion): ServiceOrder {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            if (! Gate::forUser($ator)->allows('scheduleDelivery', $os)) {
                throw new AuthorizationException('Você não tem permissão para esta ação.');
            }
            if ($os->version !== $expectedVersion) {
                throw new StaleServiceOrderException;
            }
            if (in_array($os->status, [ServiceOrderStatus::Delivered, ServiceOrderStatus::Cancelled], true)) {
                throw ValidationException::withMessages(['date' => 'Esta ordem já foi encerrada.']);
            }
            if ($os->expected_at?->getTimestamp() === $momento?->getTimestamp()) {
                return $os;
            }

            $os->forceFill(['expected_at' => $momento])->save();
            (new ServiceOrderEvent)->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'type' => ServiceOrderEventType::DeliveryScheduled,
                'action' => 'marcar_entrega',
                'actor_user_id' => $ator->id,
                'occurred_at' => Carbon::now(),
                'payload' => json_encode(['expected_at' => $momento?->toIso8601String()], JSON_THROW_ON_ERROR),
            ])->save();

            return $os->refresh();
        });
    }
}
