<?php

namespace App\Domain\Retention;

use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use App\Domain\Warranty\WarrantyTermCalculator;
use Carbon\CarbonImmutable;

/**
 * Ate quando as fotos de uma OS sao guardadas (D-44 e D-46). OS ainda na loja: sempre. Entregue: 120 dias da retirada
 * ou 30 dias depois do fim da garantia (legal mais a extra da loja), o que vier depois. Cancelada: 120 dias do
 * cancelamento. Retorno em garantia ligado a OS (D-41): enquanto estiver aberto as fotos da original ficam, e depois
 * valem tambem os prazos do retorno. Devolve null quando a foto deve ser guardada sem data.
 */
final class PhotoRetention
{
    public const DIAS_MINIMOS = 120;

    public const FOLGA_DEPOIS_DA_GARANTIA = 30;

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
        $fim = CarbonImmutable::parse($os->delivered_at)->addDays(self::DIAS_MINIMOS);
        $prazo = WarrantyTermCalculator::for($os);
        $garantia = $prazo === null ? null : ($prazo->contractualEndsOn ?? $prazo->legalEndsOn);
        if ($garantia !== null) {
            $comFolga = $garantia->addDays(self::FOLGA_DEPOIS_DA_GARANTIA);
            $fim = $comFolga->greaterThan($fim) ? $comFolga : $fim;
        }

        return $fim;
    }

    private static function cancelada(ServiceOrder $os): ?CarbonImmutable
    {
        $quando = ServiceOrderEvent::query()->where('service_order_id', $os->id)->where('action', 'cancelar')->max('occurred_at');

        return is_string($quando) ? CarbonImmutable::parse($quando)->addDays(self::DIAS_MINIMOS) : null;
    }
}
