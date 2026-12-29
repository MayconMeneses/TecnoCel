<?php

namespace App\Livewire\Finance;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\SuggestStockItems;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Escolha do item do estoque na venda (D-115): escreve, ve as sugestoes e toca na certa. Enter escolhe a primeira. */
trait PicksStockItem
{
    /** public_id do item do estoque escolhido; vazio = avulso. */
    public string $stockItem = '';

    public string $stockSearch = '';

    public function pickStockItem(string $id): void
    {
        $this->resetErrorBag('stockItem');
        $this->stockItem = $id;
        $this->updatedStockItem();
        $this->stockSearch = '';
    }

    public function pickFirstStockItem(): void
    {
        $primeiro = $this->stockOptions()->first();
        if ($primeiro !== null) {
            $this->pickStockItem($primeiro->public_id);
        }
    }

    public function clearStockItem(): void
    {
        $this->reset('stockItem', 'stockSearch', 'unitPrice');
        $this->quantity = '1';
    }

    public function updatedStockItem(): void
    {
        $item = $this->chosenStockItem();
        if ($item !== null) {
            $this->kind = $item->kind->value;
            $this->quantity = '1';
            $this->unitPrice = $item->sale_price === null ? '' : str_replace('.', ',', $item->sale_price->toDecimalString());
            $this->unitCost = '';
        }
    }

    private function chosenStockItem(): ?StockItem
    {
        return Str::isUuid($this->stockItem) ? StockItem::query()->where('public_id', $this->stockItem)->whereNull('archived_at')->withSum('movements', 'quantity_delta')->first() : null;
    }

    /** @return Collection<int, StockItem> */
    private function stockOptions(): Collection
    {
        return $this->stockItem === '' && $this->ator()->hasPermission(Permission::StockView)
            ? app(SuggestStockItems::class)->handle($this->kind, $this->stockSearch) : collect();
    }
}
