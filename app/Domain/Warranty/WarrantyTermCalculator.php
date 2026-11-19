<?php

namespace App\Domain\Warranty;

use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteItem;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Data\WarrantyTerm;
use App\Domain\Warranty\Models\Warranty;
use App\Domain\Warranty\Models\WarrantyLegalParameter;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Prazo da garantia de uma OS entregue (lote 3.4, WARRANTY_RULES secao 3). O parametro legal vigente e o de maior
 * effective_from ate o dia da retirada; sem ele, nada e calculado e o estado e pending_definition (G-13): o sistema
 * nunca escolhe 30 ou 90 dias sozinho. A contratual so estende a legal (OS-019). Por item: legal + max(extra da loja,
 * extra do item) (regra de aplicacao PROVAVEL, docs/database/05). Dias corridos no fuso da loja.
 */
final class WarrantyTermCalculator
{
    public const TIMEZONE = 'America/Fortaleza';

    public static function for(ServiceOrder $os): ?WarrantyTerm
    {
        $garantia = Warranty::query()->where('service_order_id', $os->id)->first();
        if ($garantia === null || $os->delivered_at === null) {
            return null;
        }
        $concluida = self::local($os->completed_at);
        $disponivel = self::local($os->getAttribute('made_available_at'));
        $retirada = self::local($os->delivered_at);
        $param = WarrantyLegalParameter::query()->where('effective_from', '<=', $retirada?->toDateString())->orderByDesc('effective_from')->first();

        $marco = $param === null ? null : match ($param->start_basis) {
            'completion' => $concluida,
            'availability' => $disponivel,
            default => $retirada,
        };
        $fimLegal = $param === null || $marco === null ? null : $marco->startOfDay()->addDays($param->legal_days);
        $extra = $garantia->contractual_extra_days;

        return new WarrantyTerm(
            $param === null ? 'pending_definition' : 'defined',
            $concluida, $disponivel, $retirada,
            $param?->legal_days, $param?->start_basis, $marco, $fimLegal,
            $extra, $fimLegal?->addDays($extra),
            $garantia->terms_version, $garantia->terms_text,
            self::itens($os, $extra, $fimLegal),
        );
    }

    /** @return list<array{id: int, description: string, extraDays: int, endsOn: ?CarbonImmutable}> */
    private static function itens(ServiceOrder $os, int $extraLoja, ?CarbonImmutable $fimLegal): array
    {
        $aprovada = QuoteVersion::query()->where('service_order_id', $os->id)->where('status', QuoteStatus::Approved)->orderByDesc('number')->first();
        if ($aprovada === null) {
            return [];
        }

        return QuoteItem::query()->where('quote_version_id', $aprovada->id)->orderBy('position')->get()
            ->map(function (QuoteItem $i) use ($extraLoja, $fimLegal): array {
                $extra = max($extraLoja, (int) $i->warranty_extra_days);

                return ['id' => $i->id, 'description' => $i->description, 'extraDays' => $extra, 'endsOn' => $fimLegal?->addDays($extra)];
            })->values()->all();
    }

    private static function local(mixed $instante): ?CarbonImmutable
    {
        if ($instante === null) {
            return null;
        }
        $data = $instante instanceof DateTimeInterface ? CarbonImmutable::instance($instante) : CarbonImmutable::parse((string) $instante);

        return $data->setTimezone(self::TIMEZONE);
    }
}
