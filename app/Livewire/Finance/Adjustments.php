<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Actions\RecordAdjustment;
use App\Domain\Finance\Models\FinancialAdjustment;
use App\Domain\Finance\Models\Payment;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Ajustes de cobranca da OS (lote 3.2): abatimento ou acrescimo com motivo, so para quem tem a permissao. */
final class Adjustments extends Component
{
    #[Locked]
    public int $orderId;

    public string $adjustmentDirection = '';

    public string $adjustmentAmount = '';

    public string $adjustmentReason = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        Gate::authorize('adjust', [Payment::class, $this->ordem()]);
    }

    public function save(RecordAdjustment $ajustar): void
    {
        $this->resetErrorBag();
        try {
            $ajustar->handle($this->ator(), $this->ordem()->id, $this->adjustmentDirection, $this->adjustmentAmount, $this->adjustmentReason);
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('ordens.show', ['order' => $this->ordem()->public_id]));
            $this->redirectRoute('password.confirm');

            return;
        }
        // Recarrega a pagina: o bloco de pagamentos mostra o saldo novo.
        session()->flash('adjustment_status', 'Ajuste registrado.');
        $this->redirectRoute('ordens.show', ['order' => $this->ordem()->public_id]);
    }

    public function render(): View
    {
        $os = $this->ordem();
        Gate::authorize('adjust', [Payment::class, $os]);

        return view('livewire.finance.adjustments', [
            'adjustments' => FinancialAdjustment::query()->with('createdBy')->where('service_order_id', $os->id)->orderBy('created_at')->orderBy('id')->get(),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }

    private function ordem(): ServiceOrder
    {
        $os = ServiceOrder::query()->findOrFail($this->orderId);
        abort_unless(Gate::allows('view', $os), 404);

        return $os;
    }
}
