<?php

namespace App\Domain\ServiceOrders\Delivery;

use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\WarrantyCoverageCheck;
use App\Support\Money\Money;
use Illuminate\Validation\ValidationException;

/**
 * Valor cobrado base fixado na entrega (D-17, FINANCIAL_RULES secao 2): o total da versao aprovada vigente (a de maior
 * numero) quando a OS foi consertada; 0 quando foi devolvida sem conserto (D-02, D-15, D-21) ou e retorno em garantia
 * sem orcamento aprovado (garantia coberta). Ajustes de cobranca ficam para a Fase 3. Calculado so no servidor.
 */
final class ChargedBaseAmount
{
    public static function for(ServiceOrder $os): Money
    {
        // Retorno em garantia coberto: valor ao cliente zero mesmo que exista versao aprovada (D-03, FIN-D05).
        if ($os->outcome === ServiceOrderOutcome::NotRepaired || app(WarrantyCoverageCheck::class)->isCovered($os)) {
            return Money::zero();
        }
        $aprovada = QuoteVersion::query()->where('service_order_id', $os->id)->where('status', QuoteStatus::Approved)->orderByDesc('number')->first();
        if ($aprovada !== null) {
            return $aprovada->total_amount;
        }
        if ($os->kind === 'warranty_return') {
            return Money::zero();
        }

        throw ValidationException::withMessages(['transition' => 'Esta ordem não tem orçamento aprovado; não é possível fixar o valor cobrado.']);
    }
}
