<?php

namespace App\Domain\Retention;

use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use App\Domain\Warranty\WarrantyTermCalculator;
use Carbon\CarbonImmutable;

/**
 * Ate quando as fotos e a senha de desbloqueio de uma OS sao guardadas (D-44, D-46 e decisao do dono de 2026-11-29).
 * OS ainda na loja: sempre. Entregue com garantia: ate o fim da garantia (o que vier por ultimo entre a legal e a da
 * loja), sem folga. Entregue sem garantia calculada: 120 dias da retirada. Cancelada: 120 dias do cancelamento. Retorno em garantia ligado a OS (D-41): enquanto estiver aberto as fotos da original ficam, e depois
 * valem tambem os prazos do retorno. Devolve null quando a foto deve ser guardada sem data.
 */
final class PhotoRetention
{
    public const DIAS_MINIMOS = 120;

    public static function keepUntil(ServiceOrder $os, int $profundidade = 0): ?CarbonImmutable
    {
        $fim = match ($os->status) {
            ServiceOrderStatus::Delivered => self::entregue($os),
            ServiceOrderStatus::Cancelled => self::cancelada($os),
            default => null,
        };
        if ($fim === null || $profundidade > 3) {
            return $fim;
        }
        foreach (ServiceOrder::query()->where('origin_service_order_id', $os->id)->get() as $retorno) {
            $doRetorno = self::keepUntil($retorno, $profundidade + 1);
            if ($doRetorno === null) {
                return null;   // retorno ainda aberto: a foto da original e prova do caso
            }
            $fim = $doRetorno->greaterThan($fim) ? $doRetorno : $fim;
        }

        return $fim;
    }

    private static function entregue(ServiceOrder $os): ?CarbonImmutable
    {
        if ($os->delivered_at === null) {
            return null;
        }
        $prazo = WarrantyTermCalculator::for($os);
        // O fim que vier por ultimo entre a garantia legal e a da loja.
        $garantia = null;
        foreach ([$prazo?->legalEndsOn, $prazo?->contractualEndsOn] as $data) {
            if ($data !== null && ($garantia === null || $data->greaterThan($garantia))) {
                $garantia = $data;
            }
        }

        return $garantia ?? CarbonImmutable::parse($os->delivered_at)->addDays(self::DIAS_MINIMOS);
    }

    private static function cancelada(ServiceOrder $os): ?CarbonImmutable
    {
        $quando = ServiceOrderEvent::query()->where('service_order_id', $os->id)->where('action', 'cancelar')->max('occurred_at');

        return is_string($quando) ? CarbonImmutable::parse($quando)->addDays(self::DIAS_MINIMOS) : null;
    }
}
