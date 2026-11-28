<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\WarrantyTermCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Garantia da OS entregue (lote 3.4, OS-016, OS-018): datas separadas, prazo legal (ou "pendente de definicao" ate o
 * parecer juridico, G-13), garantia contratual e cobertura por item. Sem valores em dinheiro: o tecnico tambem ve,
 * menos os itens do orcamento.
 */
final class WarrantyPanel extends Component
{
    #[Locked]
    public int $orderId;

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $this->ordem();
    }

    public function render(): View
    {
        $ator = auth()->user();
        $os = $this->ordem();

        return view('livewire.service-orders.warranty-panel', [
            'term' => WarrantyTermCalculator::for($os),
            'orderPublicId' => $os->public_id,
            // D-66: o termo em PDF traz os precos; so quem ve os valores da OS baixa.
            'canDownloadTerm' => $ator instanceof User && $ator->hasPermission(Permission::ServiceOrderViewValues),
            // Os itens sao conteudo do orcamento: o tecnico (sem quote.view) nao os ve (G-17, G2-10).
            'showItems' => $ator instanceof User && $ator->hasPermission(Permission::QuoteView),
        ]);
    }

    private function ordem(): ServiceOrder
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User && $ator->hasPermission(Permission::WarrantyView), 403);
        $os = ServiceOrder::query()->findOrFail($this->orderId);
        abort_unless(Gate::allows('view', $os), 404);

        return $os;
    }
}
