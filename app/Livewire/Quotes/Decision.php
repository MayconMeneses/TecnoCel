<?php

namespace App\Livewire\Quotes;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Actions\ApproveQuote;
use App\Domain\Quotes\Actions\RefuseQuote;
use App\Domain\Quotes\Enums\ApprovalPart;
use App\Domain\Quotes\Enums\QuoteDecisionChannel;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Decisao do cliente sobre a versao enviada (lote 2.6): o funcionario aprova (canal, quem aprovou, peca) ou recusa em
 * um clique. Ids e chave de operacao travados; a autorizacao e refeita na Action a cada chamada.
 */
final class Decision extends Component
{
    #[Locked]
    public int $orderId;

    #[Locked]
    public int $versionId;

    #[Locked]
    public string $requestKey = '';

    /** Versao da OS vista quando a tela abriu: se outra pessoa mudar a OS, a decisao recebe 409 (OS-D12). */
    #[Locked]
    public int $loadedVersion = 0;

    public string $channel = '';

    public string $approvedByName = '';

    public string $part = '';

    public function mount(int $orderId, int $versionId): void
    {
        $this->orderId = $orderId;
        $this->versionId = $versionId;
        $this->requestKey = bin2hex(random_bytes(16));
        Gate::authorize('decide', $this->versao());
        $this->loadedVersion = $this->ordem()->version;
        // D-105: na maioria das vezes quem aprova e o proprio cliente e a peca esta na loja; os dois podem ser trocados.
        $this->approvedByName = $this->ordem()->customer->name;
        $this->part = ApprovalPart::Available->value;
    }

    public function approve(ApproveQuote $aprovar): void
    {
        $this->executar(fn (User $u) => $aprovar->handle(
            $u,
            $this->versao()->id,
            QuoteDecisionChannel::tryFrom($this->channel) ?? throw ValidationException::withMessages(['channel' => 'Escolha o canal da aprovação.']),
            $this->approvedByName,
            ApprovalPart::tryFrom($this->part) ?? throw ValidationException::withMessages(['part' => 'Informe se a peça está disponível ou a obter.']),
            $this->loadedVersion,
            $this->requestKey,
        ), 'Orçamento aprovado.');
    }

    public function refuse(RefuseQuote $recusar): void
    {
        $this->executar(fn (User $u) => $recusar->handle($u, $this->versao()->id, $this->loadedVersion, $this->requestKey), 'Orçamento recusado.');
    }

    public function render(): View
    {
        return view('livewire.quotes.decision', [
            'channels' => QuoteDecisionChannel::cases(),
            'parts' => ApprovalPart::cases(),
        ]);
    }

    private function versao(): QuoteVersion
    {
        return QuoteVersion::query()->where('service_order_id', $this->orderId)->findOrFail($this->versionId);
    }

    private function ordem(): ServiceOrder
    {
        return ServiceOrder::query()->findOrFail($this->orderId);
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
        session()->flash('decision_status', $mensagem);
        $this->redirectRoute('ordens.orcamento', ['order' => $this->ordem()->public_id]);
    }
}
