<?php

namespace App\Domain\Quotes\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Data\QuoteDraftData;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\Quotes\QuoteCalculator;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Salva itens, desconto e observacao do rascunho. Os totais saem do QuoteCalculator no servidor; nenhum valor de total
 * vem da tela. Edicao em versao enviada nao existe: a alteracao relevante passa por ReviseQuote (nova versao).
 */
final class UpdateQuoteDraft
{
    public function __construct(private readonly WriteQuoteItems $itens) {}

    public function handle(User $ator, int $versionId, QuoteDraftData $dados): QuoteVersion
    {
        return DB::transaction(function () use ($ator, $versionId, $dados): QuoteVersion {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail(QuoteVersion::query()->findOrFail($versionId)->service_order_id);
            $versao = QuoteVersion::query()->lockForUpdate()->findOrFail($versionId);
            Gate::forUser($ator)->authorize('view', $os);
            Gate::forUser($ator)->authorize('update', $versao);

            if ($versao->status !== QuoteStatus::Draft || $os->status !== ServiceOrderStatus::InDiagnosis) {
                throw ValidationException::withMessages(['quote' => 'Só o rascunho de uma ordem em diagnóstico pode ser editado.']);
            }
            $totais = QuoteCalculator::totals($dados);
            $this->itens->handle($versao->id, $dados->items);
            $versao->forceFill([
                'subtotal_amount' => $totais->subtotal,
                'discount_amount' => $totais->discount,
                'discount_basis_points' => $totais->discountBasisPoints,
                'total_amount' => $totais->total,
                'notes' => $dados->notes,
            ])->save();

            return $versao->refresh();
        });
    }
}
