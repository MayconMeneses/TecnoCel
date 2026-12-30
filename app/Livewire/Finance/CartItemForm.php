<?php

namespace App\Livewire\Finance;

use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Finance\Data\LooseSaleLine;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockLedger;
use App\Domain\Stock\StockPhoto;
use Illuminate\Support\Str;

/**
 * Item escolhido ou digitado para o carrinho (D-74): da lista do estoque, avulso (peca ou acessorio) ou aparelho
 * digitado com marca, modelo e IMEI. "Por no carrinho" confere o item com a mesma regra da venda (LooseSaleLine) e
 * mostra o erro no campo; o fechamento confere tudo de novo no servidor.
 */
trait CartItemForm
{
    use PicksStockItem;
    use SaleDeviceFields;

    public string $kind = 'accessory';

    public string $description = '';

    public string $quantity = '1';

    public string $unitPrice = '';

    public string $unitCost = '';

    public function addItem(StockLedger $livro): void
    {
        $this->resetErrorBag();
        $this->cartFeedback = '';
        if ($this->stockItem !== '') {
            $this->addStockItem();

            return;
        }
        $linha = LooseSaleLine::fromInput($this->kind, $this->description, $this->quantity, $this->unitPrice, $this->unitCost, $this->device(), $livro);
        $this->lines[] = [
            'key' => bin2hex(random_bytes(8)), 'item' => '', 'name' => $linha->label(), 'quantity' => (string) $linha->quantity,
            'price' => $this->unitPrice, 'device' => $linha->device !== null, 'kind' => $linha->kind->value,
            'description' => $this->description, 'cost' => $this->unitCost, 'deviceData' => $linha->device === null ? [] : $this->device(),
        ];
        $this->clearItemForm();
    }

    public function updatedKind(): void
    {
        $this->stockItem = '';
    }

    /** Item da lista do estoque: a mesma linha da leitura do codigo (soma a quantidade se ja estiver no carrinho). */
    private function addStockItem(): void
    {
        $item = $this->chosenStockItem();
        if ($item === null) {
            $this->addError('stockItem', 'Escolha um item do estoque desta loja.');

            return;
        }
        // D-120: o preco cadastrado vale; o campo so e lido quando o item nao tem preco.
        $this->unitPrice = $item->sale_price === null ? $this->unitPrice : $this->priceText($item);
        $erros = [];
        $qtd = LooseSaleLine::quantity($item->kind, $this->quantity, $erros);
        LooseSaleLine::price($this->unitPrice, $erros);
        foreach ($erros as $campo => $mensagem) {
            $this->addError($campo, $mensagem);
        }
        if ($erros === []) {
            $this->putStockLine($item, $qtd, $this->unitPrice);
            $this->clearItemForm();
        }
    }

    private function clearItemForm(): void
    {
        $this->reset('description', 'unitPrice', 'unitCost', 'stockItem', 'stockSearch');
        $this->resetDevice();
        $this->quantity = '1';
    }

    /**
     * A linha avulsa e de aparelho com termo de garantia (D-56, D-61): celular ou tablet digitado.
     *
     * @param  array<string, mixed>  $linha
     */
    private function looseLineHasTerm(array $linha): bool
    {
        return ($linha['item'] ?? '') === '' && ($linha['kind'] ?? '') === SaleKind::Device->value
            && DeviceType::orPhone($linha['deviceData']['type'] ?? null)->hasWarrantyTerm();
    }

    /**
     * D-89: foto do item escolhido e das linhas do estoque no carrinho (public_id => endereco), numa consulta so.
     *
     * @return array{0: ?string, 1: array<string, string>}
     */
    private function stockPhotos(): array
    {
        $ids = array_values(array_unique(array_filter([$this->stockItem, ...array_column($this->lines, 'item')], fn (string $id): bool => Str::isUuid($id))));
        if ($ids === []) {
            return [null, []];
        }
        $urls = [];
        foreach (StockItem::query()->whereIn('public_id', $ids)->whereNotNull('photo_version')->get() as $item) {
            $urls[$item->public_id] = (string) StockPhoto::url($item);
        }

        return [$urls[$this->stockItem] ?? null, $urls];
    }
}
