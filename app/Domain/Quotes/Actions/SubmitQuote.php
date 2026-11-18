<?php

namespace App\Domain\Quotes\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Data\QuoteItemData;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\Quotes\QuoteCalculator;
use App\Domain\ServiceOrders\Actions\TransitionServiceOrder;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Enviar orcamento: o rascunho vira "enviado" (congelado pelo banco) e a OS passa de em_diagnostico para
 * aguardando_aprovacao pelo motor de estados. Os totais sao recalculados dos itens gravados. Mesma chave de
 * operacao repetida devolve a versao ja enviada (duplo clique).
 */
final class SubmitQuote
{
    public function __construct(private readonly TransitionServiceOrder $motor) {}

    public function handle(User $ator, int $versionId, int $expectedOrderVersion, ?string $requestKey = null): QuoteVersion
    {
        return DB::transaction(function () use ($ator, $versionId, $expectedOrderVersion, $requestKey): QuoteVersion {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail(QuoteVersion::query()->findOrFail($versionId)->service_order_id);
            $versao = QuoteVersion::query()->lockForUpdate()->findOrFail($versionId);
            Gate::forUser($ator)->authorize('view', $os);
            Gate::forUser($ator)->authorize('send', $versao);

            if ($versao->status === QuoteStatus::Sent && $requestKey !== null && $this->jaProcessada($os, $requestKey)) {
                return $versao;
            }
            if ($versao->status !== QuoteStatus::Draft) {
                throw ValidationException::withMessages(['quote' => 'Só um rascunho pode ser enviado.']);
            }
            $itens = $versao->items()->get();
            if ($itens->isEmpty()) {
                throw ValidationException::withMessages(['quote' => 'Inclua ao menos um item antes de enviar o orçamento.']);
            }
            $totais = QuoteCalculator::fromParts(
                $itens->map(fn ($i): QuoteItemData => new QuoteItemData($i->kind, $i->description, $i->quantity, $i->unit_price))->all(),
                $versao->discount_basis_points === null ? $versao->discount_amount : null,
                $versao->discount_basis_points,
            );

            // Motor primeiro: valida estado, permissao e versao da OS (409) antes de congelar a versao.
            $this->motor->handle($ator, $os->id, ServiceOrderTransition::SendQuote, new TransitionRequest($expectedOrderVersion, null, $requestKey));
            $versao->forceFill([
                'status' => QuoteStatus::Sent,
                'subtotal_amount' => $totais->subtotal,
                'discount_amount' => $totais->discount,
                'discount_basis_points' => $totais->discountBasisPoints,
                'total_amount' => $totais->total,
                'sent_at' => Carbon::now(),
                'sent_by_user_id' => $ator->id,
            ])->save();

            return $versao->refresh();
        });
    }

    private function jaProcessada(ServiceOrder $os, string $chave): bool
    {
        return ServiceOrderEvent::query()->where('service_order_id', $os->id)->where('request_key', $chave)
            ->where('action', ServiceOrderTransition::SendQuote->value)->exists();
    }
}
