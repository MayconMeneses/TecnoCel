<?php

namespace App\Domain\Quotes\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Data\QuoteItemData;
use App\Domain\Quotes\Data\QuoteTotals;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Actions\TransitionServiceOrder;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Revisar orcamento (OS-013): a versao enviada vira "substituida" e continua gravada sem mudanca; nasce um novo rascunho
 * com os mesmos itens, desconto e observacao, e a OS volta a em_diagnostico pelo motor de estados.
 */
final class ReviseQuote
{
    public function __construct(
        private readonly TransitionServiceOrder $motor,
        private readonly InsertQuoteDraft $inserir,
        private readonly WriteQuoteItems $itens,
    ) {}

    public function handle(User $ator, int $versionId, int $expectedOrderVersion, ?string $requestKey = null): QuoteVersion
    {
        return DB::transaction(function () use ($ator, $versionId, $expectedOrderVersion, $requestKey): QuoteVersion {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail(QuoteVersion::query()->findOrFail($versionId)->service_order_id);
            $antiga = QuoteVersion::query()->lockForUpdate()->findOrFail($versionId);
            Gate::forUser($ator)->authorize('view', $os);
            Gate::forUser($ator)->authorize('revise', $antiga);

            if ($requestKey !== null && $antiga->status === QuoteStatus::Superseded && $this->jaProcessada($os, $requestKey)) {
                return QuoteVersion::query()->where('service_order_id', $os->id)->where('status', QuoteStatus::Draft->value)->firstOrFail();
            }
            if ($antiga->status !== QuoteStatus::Sent) {
                throw ValidationException::withMessages(['quote' => 'Só um orçamento enviado e ainda sem decisão pode ser revisado.']);
            }

            $this->motor->handle($ator, $os->id, ServiceOrderTransition::ReviseQuote, new TransitionRequest($expectedOrderVersion, null, $requestKey));
            $antiga->forceFill(['status' => QuoteStatus::Superseded])->save();

            $nova = $this->inserir->handle($ator, $os, new QuoteTotals($antiga->subtotal_amount, $antiga->discount_amount, $antiga->total_amount, $antiga->discount_basis_points), $antiga->notes);
            $this->itens->handle($nova->id, $antiga->items()->get()
                ->map(fn ($i): QuoteItemData => new QuoteItemData($i->kind, $i->description, $i->quantity, $i->unit_price))->all());

            return $nova;
        });
    }

    private function jaProcessada(ServiceOrder $os, string $chave): bool
    {
        return ServiceOrderEvent::query()->where('service_order_id', $os->id)->where('request_key', $chave)
            ->where('action', ServiceOrderTransition::ReviseQuote->value)->exists();
    }
}
