<?php

namespace App\Livewire\Quotes;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Actions\ReviseQuote;
use App\Domain\Quotes\Actions\SaveAndSubmitQuote;
use App\Domain\Quotes\Actions\SaveQuoteDraft;
use App\Domain\Quotes\Data\QuoteDraftData;
use App\Domain\Quotes\Data\QuoteTotals;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\Quotes\QuoteCalculator;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Orcamento da OS: edita o rascunho e lista as versoes. A tela so envia o texto digitado; os totais mostrados e
 * gravados vem do servidor (QuoteCalculator). Ids e chave de operacao sao travados contra adulteracao.
 */
#[Layout('layouts.app')]
#[Title('Orçamento da ordem de serviço')]
final class Editor extends Component
{
    #[Locked]
    public int $orderId;

    #[Locked]
    public ?int $draftId = null;

    #[Locked]
    public string $requestKey = '';

    /** Versao da OS vista na tela; atualizada so depois de uma acao que deu certo (OS-D12, 409 se outra pessoa mudou). */
    #[Locked]
    public int $loadedVersion = 0;

    /** @var list<array{kind: string, description: string, quantity: string, unitPrice: string}> */
    public array $items = [];

    public string $discountMode = 'none';

    public string $discountValue = '';

    public string $notes = '';

    public function mount(ServiceOrder $order): void
    {
        $os = ServiceOrder::query()->findOrFail($order->id);
        Gate::authorize('view', $os);
        $this->orderId = $os->id;
        $this->loadedVersion = $os->version;
        $this->carregarRascunho();
    }

    public function addItem(): void
    {
        if (count($this->items) < QuoteDraftData::MAX_ITEMS) {
            $this->items[] = ['kind' => 'service', 'description' => '', 'quantity' => '1', 'unitPrice' => ''];
        }
    }

    public function removeItem(int $indice): void
    {
        unset($this->items[$indice]);
        $this->items = array_values($this->items);
    }

    public function save(SaveQuoteDraft $salvar): void
    {
        $this->executar(fn (User $u) => $salvar->handle($u, $this->orderId, $this->draftId, $this->dados()), 'Rascunho salvo.');
    }

    public function send(SaveAndSubmitQuote $enviar): void
    {
        $this->executar(function (User $u) use ($enviar): void {
            $enviar->handle($u, $this->orderId, $this->draftId, $this->dados(), $this->loadedVersion, $this->requestKey);
            $this->loadedVersion = $this->ordem()->version;
        }, 'Orçamento enviado.');
    }

    public function revise(ReviseQuote $revisar, int $versionId): void
    {
        $this->executar(function (User $u) use ($revisar, $versionId): void {
            $revisar->handle($u, QuoteVersion::query()->where('service_order_id', $this->orderId)->findOrFail($versionId)->id, $this->loadedVersion, $this->requestKey);
            $this->loadedVersion = $this->ordem()->version;
        }, 'Nova versão criada para revisão.');
    }

    public function render(): View
    {
        $os = $this->ordem();
        Gate::authorize('view', $os);
        $versoes = QuoteVersion::query()->with(['items', 'sentBy', 'decidedBy'])->where('service_order_id', $os->id)->orderByDesc('number')->get();
        $ator = auth()->user();
        $editando = $this->draftId !== null || $this->podeComecar($os);

        return view('livewire.quotes.editor', [
            'order' => $os,
            'versions' => $versoes,
            'preview' => $editando ? $this->previa() : null,
            'editing' => $editando,
            'canDraft' => $ator instanceof User && $ator->can('quote.draft'),
            'canSend' => $ator instanceof User && $ator->can('quote.send'),
            'canRevise' => $ator instanceof User && $ator->can('quote.revise'),
            'canDecide' => $ator instanceof User && $ator->can('quote.record_decision'),
        ]);
    }

    private function ordem(): ServiceOrder
    {
        return ServiceOrder::query()->findOrFail($this->orderId);
    }

    /** D-105: a tela ja abre pronta para preencher; nada e gravado ate salvar ou enviar. */
    private function podeComecar(ServiceOrder $os): bool
    {
        $ator = auth()->user();

        return $ator instanceof User && $ator->can('quote.draft') && $os->status === ServiceOrderStatus::InDiagnosis
            && ! QuoteVersion::query()->where('service_order_id', $os->id)->whereIn('status', [QuoteStatus::Draft->value, QuoteStatus::Sent->value])->exists();
    }

    /** Primeiro orcamento da OS: o item ja vem com o "Serviço a realizar" do diagnostico, em uma linha. */
    private function sugerirItem(): void
    {
        $os = $this->ordem();
        if ($this->draftId !== null || ! $this->podeComecar($os)) {
            return;
        }
        $primeiro = ! QuoteVersion::query()->where('service_order_id', $os->id)->exists();
        $servico = $primeiro ? mb_substr(trim((string) preg_replace('/\s+/u', ' ', $os->planned_service ?? '')), 0, 200) : '';
        $this->items = [['kind' => 'service', 'description' => $servico, 'quantity' => '1', 'unitPrice' => '']];
    }

    private function dados(): QuoteDraftData
    {
        return QuoteDraftData::fromInput($this->items, $this->discountMode, $this->discountValue, $this->notes);
    }

    /** Totais para mostrar na tela, calculados no servidor a partir do que esta digitado; null enquanto houver erro. */
    private function previa(): ?QuoteTotals
    {
        try {
            return QuoteCalculator::totals($this->dados());
        } catch (ValidationException) {
            return null;
        }
    }

    /** @param  callable(User): mixed  $acao */
    private function executar(callable $acao, string $mensagem): void
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);
        $this->resetErrorBag();
        try {
            $acao($ator);
        } catch (StaleServiceOrderException) {
            $this->addError('quote', 'A ordem foi alterada por outra pessoa. Recarregue a página e confira antes de continuar.');

            return;
        }
        $this->requestKey = bin2hex(random_bytes(16));
        $this->carregarRascunho();
        session()->flash('status', $mensagem);
    }

    private function carregarRascunho(): void
    {
        $this->requestKey = $this->requestKey !== '' ? $this->requestKey : bin2hex(random_bytes(16));
        $rascunho = QuoteVersion::query()->with('items')->where('service_order_id', $this->orderId)
            ->where('status', QuoteStatus::Draft->value)->first();
        $this->draftId = $rascunho?->id;
        $this->items = $rascunho === null ? [] : $rascunho->items->map(fn ($i): array => [
            'kind' => $i->kind->value, 'description' => $i->description, 'quantity' => (string) $i->quantity,
            'unitPrice' => $this->emReais($i->unit_price),
        ])->all();
        [$this->discountMode, $this->discountValue] = match (true) {
            $rascunho?->discount_basis_points !== null => ['percent', $this->emPercentual($rascunho->discount_basis_points)],
            $rascunho !== null && $rascunho->discount_amount->isPositive() => ['fixed', $this->emReais($rascunho->discount_amount)],
            default => ['none', ''],
        };
        $this->notes = $rascunho->notes ?? '';
        $this->sugerirItem();
    }

    /** Valor no formato digitado pelo usuario (pt-BR, virgula decimal), o mesmo que o parser aceita de volta. */
    private function emReais(Money $valor): string
    {
        return str_replace('.', ',', $valor->toDecimalString());
    }

    /** Pontos-base no formato digitado (1000 = "10", 750 = "7,5", 725 = "7,25"), o mesmo que QuoteDraftData aceita. */
    private function emPercentual(int $pontosBase): string
    {
        $resto = $pontosBase % 100;

        return intdiv($pontosBase, 100).($resto === 0 ? '' : ','.rtrim(sprintf('%02d', $resto), '0'));
    }
}
