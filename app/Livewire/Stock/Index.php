<?php

namespace App\Livewire\Stock;

use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Actions\FindStockItemByCode;
use App\Domain\Stock\Models\StockItem;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Aba Estoque (D-50): itens com o saldo (soma do livro), filtro por tipo, busca e aviso de estoque baixo. O codigo lido
 * (leitor ou digitado) abre o item. So leitura: entrada, ajuste e edicao ficam no item.
 */
#[Layout('layouts.app')]
#[Title('Estoque')]
final class Index extends Component
{
    #[Url]
    public string $kind = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'baixo')]
    public bool $lowOnly = false;

    #[Url(as: 'arquivados')]
    public bool $archived = false;

    public string $code = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', StockItem::class);
    }

    public function scan(FindStockItemByCode $achar): void
    {
        $this->resetErrorBag('code');
        $item = $achar->handle($this->ator(), $this->code);
        $this->code = '';
        if ($item === null) {
            $this->addError('code', 'Código não encontrado no estoque. Confira o código ou cadastre o item.');

            return;
        }
        $this->redirectRoute('estoque.show', ['item' => $item->public_id], navigate: false);
    }

    public function render(): View
    {
        Gate::authorize('viewAny', StockItem::class);
        $tipo = SaleKind::tryFrom($this->kind);
        $busca = trim(mb_substr($this->search, 0, 80));
        $itens = StockItem::query()->whereNull('removed_at')
            ->when($tipo !== null, fn ($q) => $q->where('kind', $tipo?->value))
            ->when(! $this->archived, fn ($q) => $q->whereNull('archived_at'))
            ->when($busca !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'ilike', '%'.addcslashes($busca, '%_\\').'%')
                ->orWhere('barcode', $busca)->orWhere('device_imei', $busca)))
            ->withSum('movements', 'quantity_delta')
            ->orderBy('name')->orderBy('id')->limit(300)->get();
        if ($this->lowOnly) {
            $itens = $itens->filter(fn (StockItem $i): bool => $i->isLow())->values();
        }

        return view('livewire.stock.index', [
            'items' => $itens,
            'kinds' => SaleKind::cases(),
            'canCreate' => Gate::allows('create', StockItem::class),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
