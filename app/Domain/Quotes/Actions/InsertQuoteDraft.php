<?php

namespace App\Domain\Quotes\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Data\QuoteTotals;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;

/**
 * Passo interno (sem autorizacao): grava um rascunho com o proximo numero da OS. Quem chama (CreateQuoteDraft,
 * ReviseQuote) ja travou a OS, autorizou e conferiu o estado; o indice parcial do banco garante uma versao aberta por OS.
 */
final class InsertQuoteDraft
{
    public function handle(User $ator, ServiceOrder $os, ?QuoteTotals $totais = null, ?string $notas = null): QuoteVersion
    {
        $proximo = (int) QuoteVersion::query()->where('service_order_id', $os->id)->max('number') + 1;
        $zero = Money::zero();
        $versao = new QuoteVersion;
        $versao->forceFill([
            'service_order_id' => $os->id,
            'number' => $proximo,
            'status' => QuoteStatus::Draft,
            'subtotal_amount' => $totais->subtotal ?? $zero,
            'discount_amount' => $totais->discount ?? $zero,
            'discount_basis_points' => $totais?->discountBasisPoints,
            'total_amount' => $totais->total ?? $zero,
            'notes' => $notas,
            'created_by_user_id' => $ator->id,
        ])->save();

        return $versao->refresh();
    }
}
