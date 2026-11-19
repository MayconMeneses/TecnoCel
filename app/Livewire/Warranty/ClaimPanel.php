<?php

namespace App\Livewire\Warranty;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Quotes\Models\QuoteItem;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Actions\DecideWarrantyCoverage;
use App\Domain\Warranty\Actions\StartCoveredWarrantyRepair;
use App\Domain\Warranty\Enums\WarrantyCoverage;
use App\Domain\Warranty\Models\WarrantyClaim;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Reclamacao do retorno em garantia (lote 3.5): original, datas, prazo apurado e a decisao de cobertura. Quem tem
 * warranty.coverage_decide decide uma vez, antes do conserto; com "coberto", inicia o conserto sem orcamento.
 */
final class ClaimPanel extends Component
{
    #[Locked]
    public int $orderId;

    #[Locked]
    public int $loadedVersion = 0;

    #[Locked]
    public string $requestKey = '';

    public string $coverage = '';

    public string $coverageReason = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $this->loadedVersion = $this->ordem()->version;
        $this->requestKey = bin2hex(random_bytes(16));
    }

    public function decide(DecideWarrantyCoverage $decidir): void
    {
        $this->resetErrorBag();
        try {
            $decidir->handle($this->ator(), $this->ordem()->id, $this->coverage, $this->coverageReason);
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('ordens.show', ['order' => $this->ordem()->public_id]));
            $this->redirectRoute('password.confirm');

            return;
        }
        $this->recarregar('Decisão de cobertura registrada.');
    }

    public function startRepair(StartCoveredWarrantyRepair $iniciar): void
    {
        $this->resetErrorBag();
        try {
            $iniciar->handle($this->ator(), $this->ordem()->id, $this->loadedVersion, $this->requestKey);
        } catch (StaleServiceOrderException) {
            $this->addError('os', 'A ordem foi alterada por outra pessoa. Recarregue a página e confira o estado atual antes de continuar.');

            return;
        }
        $this->recarregar('Conserto em garantia iniciado.');
    }

    public function render(): View
    {
        $os = $this->ordem();
        $ator = $this->ator();
        $claim = WarrantyClaim::query()->with(['original', 'decidedBy'])->where('service_order_id', $os->id)->firstOrFail();
        $antesDoConserto = in_array($os->status, [ServiceOrderStatus::Received, ServiceOrderStatus::InDiagnosis], true);
        $responsavel = $ator->hasPermission(Permission::ServiceOrderViewAll) || $os->assigned_technician_id === $ator->id;
        $podeDecidir = $claim->coverage === null && $antesDoConserto && $responsavel && $ator->hasPermission(Permission::WarrantyCoverageDecide);

        return view('livewire.warranty.claim-panel', [
            'claim' => $claim,
            'item' => $claim->claimed_quote_item_id !== null && $ator->hasPermission(Permission::QuoteView)
                ? QuoteItem::query()->find($claim->claimed_quote_item_id)?->description : null,
            'canDecide' => $podeDecidir,
            'canStartRepair' => $claim->coverage === WarrantyCoverage::Covered && $os->status === ServiceOrderStatus::InDiagnosis
                && $responsavel && $ator->hasPermission(Permission::WarrantyCoverageDecide),
            'coverages' => WarrantyCoverage::cases(),
        ]);
    }

    private function recarregar(string $mensagem): void
    {
        session()->flash('claim_status', $mensagem);
        $this->redirectRoute('ordens.show', ['order' => $this->ordem()->public_id]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User && $ator->hasPermission(Permission::WarrantyView), 403);

        return $ator;
    }

    private function ordem(): ServiceOrder
    {
        $os = ServiceOrder::query()->findOrFail($this->orderId);
        abort_unless(Gate::allows('view', $os), 404);

        return $os;
    }
}
