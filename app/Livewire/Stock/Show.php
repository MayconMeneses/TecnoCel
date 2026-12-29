<?php

namespace App\Livewire\Stock;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Stock\Actions\AdjustStock;
use App\Domain\Stock\Actions\ArchiveStockItem;
use App\Domain\Stock\Actions\RecordStockEntry;
use App\Domain\Stock\Actions\RemoveStockItem;
use App\Domain\Stock\Actions\UpdateStockItem;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Item do estoque (D-50): saldo, entrada, ajuste (so administrador, com senha recente), precos, minimo, codigo de
 * barras, arquivamento e historico. Id travado; cada acao reautoriza na Action. Outra loja responde 404.
 */
#[Layout('layouts.app')]
#[Title('Item do estoque')]
final class Show extends Component
{
    #[Locked]
    public int $itemId;

    public string $entryQuantity = '1';

    public string $entryCost = '';

    public string $adjustDelta = '';

    public string $adjustReason = '';

    public string $editCost = '';

    public string $editName = '';

    public string $editPrice = '';

    public string $editMinimum = '';

    public string $editBarcode = '';

    public string $feedback = '';

    public function mount(StockItem $item): void
    {
        Gate::authorize('view', $item);
        // D-118: apagado nao abre, menos o aparelho, que pode voltar pelo IMEI.
        abort_if($item->removed_at !== null && $item->device_imei === null, 404);
        $this->itemId = $item->id;
        $this->feedback = (string) session('estoque', '');
        $this->preencher($item);
    }

    public function entry(RecordStockEntry $acao): void
    {
        $this->rodar(fn (User $u) => $acao->handle($u, $this->itemId, $this->entryQuantity, $this->entryCost), 'Entrada registrada.');
        $this->entryQuantity = '1';
        $this->entryCost = '';
    }

    public function adjust(AdjustStock $acao): void
    {
        try {
            $this->rodar(fn (User $u) => $acao->handle($u, $this->itemId, $this->adjustDelta, $this->adjustReason), 'Ajuste registrado.');
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('estoque.show', ['item' => $this->item()->public_id]));
            $this->redirectRoute('password.confirm');

            return;
        }
        $this->reset('adjustDelta', 'adjustReason');
    }

    public function update(UpdateStockItem $acao): void
    {
        $this->rodar(fn (User $u) => $acao->handle($u, $this->itemId, $this->editCost, $this->editPrice, $this->editMinimum, $this->editBarcode, $this->editName), 'Dados do item salvos.');
    }

    /** D-118: apagar o produto; volta para a lista com o aviso. */
    public function remove(RemoveStockItem $acao): void
    {
        try {
            $item = $acao->handle($this->ator(), $this->itemId);
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('estoque.show', ['item' => $this->item()->public_id]));
            $this->redirectRoute('password.confirm');

            return;
        }
        session()->flash('estoque', 'Produto apagado: '.$item->name.'. As vendas antigas continuam guardadas.');
        $this->redirectRoute('estoque.index');
    }

    public function archive(ArchiveStockItem $acao): void
    {
        $this->rodar(fn (User $u) => $acao->handle($u, $this->itemId), 'Item arquivado.');
    }

    public function render(): View
    {
        $item = $this->item();

        return view('livewire.stock.show', [
            'item' => $item,
            'balance' => $item->balance(),
            'movements' => StockMovement::query()->with(['recordedBy', 'supportSession', 'sale', 'orderCost.order'])->where('stock_item_id', $item->id)
                ->orderByDesc('occurred_at')->orderByDesc('id')->limit(100)->get(),
            'canRecord' => $podeRegistrar = Gate::allows('record', $item),
            'canAdjust' => Gate::allows('adjust', $item),
            // D-85: o suporte corrige produto e ajusta saldo; entrada e arquivar ficam fora da lista dele (SupportWrites).
            'canEntry' => $podeRegistrar && ! (Auth::user() instanceof User && Auth::user()->isSupport()),
        ]);
    }

    private function rodar(callable $acao, string $mensagem): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $acao($this->ator());
        $this->preencher($this->item());
        $this->feedback = $mensagem;
    }

    private function preencher(StockItem $item): void
    {
        $reais = fn ($m): string => $m === null ? '' : str_replace('.', ',', $m->toDecimalString());
        $this->editName = $item->name;
        $this->editCost = $reais($item->unit_cost);
        $this->editPrice = $reais($item->sale_price);
        $this->editMinimum = $item->min_quantity === null ? '' : (string) $item->min_quantity;
        $this->editBarcode = $item->barcode ?? '';
    }

    private function item(): StockItem
    {
        $item = StockItem::query()->findOrFail($this->itemId);
        Gate::authorize('view', $item);

        return $item;
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
