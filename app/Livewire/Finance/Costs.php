<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Actions\RecordServiceOrderCost;
use App\Domain\Finance\Actions\VoidServiceOrderCost;
use App\Domain\Finance\Enums\CostKind;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Stock\Models\StockItem;
use App\Support\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Custos diretos da OS (lote 3.1): lancar e anular, so para quem tem cost.record (o bloco nem renderiza para os
 * demais). A tela valida pela Action e mostra o resultado; o total vem de SUM(numeric) no banco.
 */
final class Costs extends Component
{
    #[Locked]
    public int $orderId;

    public string $kind = '';

    public string $description = '';

    public string $quantity = '1';

    public string $amount = '';

    /** public_id do item do estoque usado no conserto (D-100); vazio = custo sem estoque. */
    public string $stockItem = '';

    /** @var array<int, string> motivo da anulacao por id do custo */
    public array $voidReasons = [];

    public string $feedback = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        Gate::authorize('viewAny', [ServiceOrderCost::class, $this->ordem()]);
    }

    public function record(RecordServiceOrderCost $lancar): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $lancar->handle($this->ator(), $this->ordem()->id, $this->kind, $this->description, $this->quantity, $this->amount, $this->stockItem);
        $this->feedback = $this->stockItem === '' ? 'Custo lançado.' : 'Custo lançado. A peça saiu do estoque.';
        $this->reset('kind', 'description', 'amount', 'stockItem');
        $this->quantity = '1';
    }

    public function void(int $costId, VoidServiceOrderCost $anular): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $custo = ServiceOrderCost::query()->where('service_order_id', $this->ordem()->id)->findOrFail($costId);
        try {
            $anular->handle($this->ator(), $custo->id, $this->voidReasons[$costId] ?? '');
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('ordens.show', ['order' => $this->ordem()->public_id]));
            $this->redirectRoute('password.confirm');

            return;
        }
        unset($this->voidReasons[$costId]);
        $this->feedback = $custo->stock_item_id === null ? 'Custo anulado.' : 'Custo anulado. A peça voltou ao estoque.';
    }

    public function render(): View
    {
        $os = $this->ordem();
        Gate::authorize('viewAny', [ServiceOrderCost::class, $os]);
        $base = ServiceOrderCost::query()->where('service_order_id', $os->id);
        $soma = (clone $base)->whereNull('voided_at')->sum('amount');

        return view('livewire.finance.costs', [
            'costs' => $base->with(['recordedBy', 'voidedBy'])->orderBy('incurred_at')->orderBy('id')->get(),
            'total' => Money::fromDecimalString(is_string($soma) ? $soma : '0.00'),
            'stockOptions' => $this->pecas(),
            'kinds' => CostKind::cases(),
            'canVoid' => $this->ator()->hasPermission(Permission::CostVoid),
        ]);
    }

    /** @return Collection<int, StockItem> pecas e acessorios com saldo */
    private function pecas(): Collection
    {
        if (! $this->ator()->hasPermission(Permission::StockView)) {
            return collect();
        }

        return StockItem::query()->where('kind', '!=', SaleKind::Device)->whereNull('archived_at')->withSum('movements', 'quantity_delta')
            ->orderBy('name')->limit(300)->get()->filter(fn (StockItem $i): bool => $i->balance() > 0)->values();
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
