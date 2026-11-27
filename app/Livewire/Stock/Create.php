<?php

namespace App\Livewire\Stock;

use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Actions\CreateStockItem;
use App\Domain\Stock\Enums\DeviceCondition;
use App\Domain\Stock\Models\StockItem;
use App\Livewire\Finance\SaleDeviceFields;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Cadastro de item no estoque com a entrada inicial (D-50). Peca e acessorio: nome, quantidade e codigo de barras
 * opcional (o leitor preenche o campo). Aparelho: um por cadastro, com tipo, marca, modelo, estado e IMEI (D-61: escolha
 * pela pesquisa ou pelas listas). A Action valida.
 */
#[Layout('layouts.app')]
#[Title('Cadastrar item no estoque')]
final class Create extends Component
{
    use SaleDeviceFields;

    public string $kind = 'accessory';

    public string $name = '';

    public string $barcode = '';

    public string $quantity = '1';

    public string $unitCost = '';

    public string $salePrice = '';

    public string $minQuantity = '';

    public function mount(): void
    {
        Gate::authorize('create', StockItem::class);
    }

    public function save(CreateStockItem $cadastrar): void
    {
        $this->resetErrorBag();
        $item = $cadastrar->handle($this->ator(), [
            'kind' => $this->kind,
            'name' => $this->name,
            'barcode' => $this->barcode,
            'quantity' => $this->quantity,
            'unitCost' => $this->unitCost,
            'salePrice' => $this->salePrice,
            'minQuantity' => $this->minQuantity,
        ], $this->device());
        session()->flash('estoque', 'Item cadastrado com '.$item->balance().' em estoque.');
        $this->redirectRoute('estoque.show', ['item' => $item->public_id]);
    }

    public function render(): View
    {
        return view('livewire.stock.create', [
            'kinds' => SaleKind::cases(),
            'conditions' => DeviceCondition::cases(),
            'picker' => $this->devicePicker(),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
