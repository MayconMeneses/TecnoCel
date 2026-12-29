<?php

namespace App\Livewire\Finance;

use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\SaleShelf;
use Illuminate\Support\Str;

/** Venda rapida (D-117): a lista com foto; tocar no + poe um no carrinho e no - tira um. Nada e gravado antes de finalizar. */
trait SellsFromShelf
{
    public string $shelfTab = SaleShelf::MAIS;

    /** Tocar na aba limpa a pesquisa, para a lista mostrar o grupo escolhido. */
    public function showShelf(string $aba): void
    {
        $this->resetErrorBag();
        $this->shelfTab = $aba;
        $this->code = '';
    }

    public function putOne(string $id): void
    {
        $this->resetErrorBag();
        $this->cartFeedback = '';
        $item = Str::isUuid($id) ? StockItem::query()->where('public_id', $id)->whereNull('archived_at')->withSum('movements', 'quantity_delta')->first() : null;
        $ja = $this->inCart()[$id] ?? 0;
        if ($item === null || $item->balance() <= $ja) {
            $this->addError('shelf', $item === null ? 'Este item não está mais no estoque.' : 'Só há '.$item->balance().' de '.$item->name.' em estoque.');

            return;
        }
        $this->putStockLine($item, 1, $item->sale_price === null ? '' : str_replace('.', ',', $item->sale_price->toDecimalString()));
    }

    public function takeOne(string $id): void
    {
        $this->resetErrorBag();
        $this->normalizeLines();
        foreach ($this->lines as $i => $l) {
            if ($l['item'] === $id) {
                $resto = (int) $l['quantity'] - 1;
                if ($resto > 0) {
                    $this->lines[$i]['quantity'] = (string) $resto;
                } else {
                    unset($this->lines[$i]);
                    $this->lines = array_values($this->lines);
                }

                return;
            }
        }
    }

    /** @return array<string, int> quantos de cada item do estoque ja estao no carrinho */
    private function inCart(): array
    {
        $this->normalizeLines();
        $qtd = [];
        foreach ($this->lines as $l) {
            if ($l['item'] !== '') {
                $qtd[$l['item']] = max(0, (int) $l['quantity']);
            }
        }

        return $qtd;
    }

    /** O texto do campo de codigo tambem filtra a lista: se achou pelo nome, nao e codigo errado. */
    private function shelfFinds(string $texto): bool
    {
        return trim($texto) !== '' && app(SaleShelf::class)->handle('', $texto)['items']->isNotEmpty();
    }
}
