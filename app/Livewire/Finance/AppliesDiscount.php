<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Data\SaleDiscount;
use App\Domain\Stock\Models\StockItem;
use App\Support\Money\Money;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Session;

/**
 * Desconto do carrinho e preco travado do estoque (D-120): produto com preco cadastrado sai pelo preco dele, e vender
 * por menos so pelo botao "Dar desconto", que fica registrado com o nome de quem vendeu.
 */
trait AppliesDiscount
{
    #[Session(key: 'tecnocel.carrinho.desconto.aberto')]
    public bool $discountOpen = false;

    #[Session(key: 'tecnocel.carrinho.desconto.tipo')]
    public string $discountKind = SaleDiscount::AMOUNT;

    #[Session(key: 'tecnocel.carrinho.desconto.valor')]
    public string $discountValue = '';

    public function openDiscount(): void
    {
        $this->discountOpen = true;
    }

    public function clearDiscount(): void
    {
        $this->reset('discountOpen', 'discountKind', 'discountValue');
        $this->resetErrorBag('discount');
    }

    /** Trocar entre reais e porcentagem limpa o numero: 10 reais nao pode virar 10% sem querer. */
    public function updatedDiscountKind(): void
    {
        $this->discountValue = '';
    }

    private function discount(): SaleDiscount
    {
        return new SaleDiscount($this->discountKind, $this->discountValue);
    }

    /** @return array{discount: Money, discountError: ?string} previa da tela; quem vale e a conta da Action */
    private function discountPreview(Money $soma): array
    {
        try {
            return ['discount' => $soma->isPositive() ? $this->discount()->resolve($soma, count($this->lines)) : Money::zero(), 'discountError' => null];
        } catch (ValidationException $e) {
            return ['discount' => Money::zero(), 'discountError' => $e->getMessage()];
        }
    }

    /**
     * Poe nas linhas do estoque o preco cadastrado agora e diz quais ficam travadas.
     *
     * @return array<string, true> public_id dos itens com preco travado
     */
    private function lockStockPrices(): array
    {
        $ids = array_values(array_filter(array_column($this->lines, 'item'), fn (mixed $id): bool => Str::isUuid($id)));
        if ($ids === []) {
            return [];
        }
        $precos = StockItem::query()->whereIn('public_id', $ids)->whereNotNull('sale_price')->get()
            ->mapWithKeys(fn (StockItem $i): array => [$i->public_id => $this->priceText($i)])->all();
        foreach ($this->lines as $i => $l) {
            $this->lines[$i]['price'] = $precos[$l['item']] ?? $l['price'];
        }

        return array_fill_keys(array_keys($precos), true);
    }

    /** Preco do estoque no formato do campo ("35,00"); vazio quando o item nao tem preco. */
    private function priceText(StockItem $item): string
    {
        return $item->sale_price === null ? '' : str_replace('.', ',', $item->sale_price->toDecimalString());
    }
}
