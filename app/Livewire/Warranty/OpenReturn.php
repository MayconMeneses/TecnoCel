<?php

namespace App\Livewire\Warranty;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteItem;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Actions\OpenWarrantyReturn;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Abrir retorno em garantia a partir da OS original entregue (lote 3.5). O balcao informa o defeito reclamado e, se
 * quiser, o item do conserto e o dia em que o defeito apareceu; cliente e aparelho vem da original no servidor.
 */
final class OpenReturn extends Component
{
    #[Locked]
    public int $orderId;

    #[Locked]
    public string $creationKey = '';

    public string $reportedDefect = '';

    public string $physicalCondition = '';

    public string $accessories = '';

    public string $claimedItemId = '';

    public string $defectNoticedDate = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $this->creationKey = bin2hex(random_bytes(16));
        $this->ordem();
    }

    public function open(OpenWarrantyReturn $abrir): void
    {
        $this->resetErrorBag();
        $item = $this->claimedItemId === '' ? null : (int) $this->claimedItemId;
        $retorno = $abrir->handle($this->ator(), $this->ordem()->id, $this->reportedDefect, $this->physicalCondition, $this->accessories, $item, $this->defectNoticedDate, $this->creationKey);
        session()->flash('return_status', 'Retorno em garantia aberto.');
        $this->redirectRoute('ordens.show', ['order' => $retorno->public_id]);
    }

    public function render(): View
    {
        $os = $this->ordem();
        $itens = collect();
        if ($this->ator()->hasPermission(Permission::QuoteView)) {
            $aprovada = QuoteVersion::query()->where('service_order_id', $os->id)->where('status', QuoteStatus::Approved)->orderByDesc('number')->first();
            $itens = $aprovada === null ? collect() : QuoteItem::query()->where('quote_version_id', $aprovada->id)->orderBy('position')->get(['id', 'description']);
        }

        return view('livewire.warranty.open-return', ['items' => $itens]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User && $ator->hasPermission(Permission::WarrantyReturnOpen), 403);

        return $ator;
    }

    private function ordem(): ServiceOrder
    {
        $this->ator();
        $os = ServiceOrder::query()->findOrFail($this->orderId);
        abort_unless(Gate::allows('view', $os), 404);

        return $os;
    }
}
