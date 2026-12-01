<?php

namespace App\Livewire\Finance;

use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Finance\Actions\CheckoutCart;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Settings\StoreLogo;
use App\Domain\Stock\Actions\FindStockItemByCode;
use App\Domain\Stock\Enums\DeviceCondition;
use App\Domain\Stock\Models\StockItem;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Carrinho da tela Vendas (D-53): o codigo lido (leitor USB, camera ou digitado) poe o item do estoque no carrinho; ler
 * o mesmo codigo soma 1. Nada sai do estoque ate "Finalizar venda": a Action confere saldo e precos no servidor e grava
 * tudo de uma vez. A chave do carrinho evita venda dupla por duplo clique ou reenvio.
 */
final class Cart extends Component
{
    use PicksBuyer;
    use TakesPayment;

    /** @var list<string> links dos termos de garantia dos aparelhos da ultima venda (D-56) */
    public array $termUrls = [];

    public string $code = '';

    /** @var list<array{item: string, name: string, quantity: string, price: string, device: bool}> */
    public array $lines = [];

    public string $cartMethod = 'pix';

    #[Locked]
    public string $requestKey = '';

    public string $cartFeedback = '';

    public function mount(): void
    {
        $this->requestKey = bin2hex(random_bytes(16));
    }

    public function scan(FindStockItemByCode $achar): void
    {
        $this->resetErrorBag();
        $this->cartFeedback = '';
        $item = $achar->handle($this->ator(), $this->code);
        $this->code = '';
        if ($item === null || $item->archived_at !== null) {
            $this->addError('code', 'Código não encontrado no estoque. Confira o código ou cadastre o item na aba Estoque.');

            return;
        }
        foreach ($this->lines as $i => $l) {
            if ($l['item'] === $item->public_id) {
                if (! $l['device']) {
                    $this->lines[$i]['quantity'] = (string) (max(0, (int) $l['quantity']) + 1);
                }

                return;
            }
        }
        $this->lines[] = [
            'item' => $item->public_id,
            'name' => $item->name.($item->device_imei ? ' · IMEI '.$item->device_imei : '').($item->device_condition instanceof DeviceCondition ? ' ('.$item->device_condition->label().')' : ''),
            'quantity' => '1',
            'price' => $item->sale_price === null ? '' : str_replace('.', ',', $item->sale_price->toDecimalString()),
            'device' => $item->device_imei !== null || $item->device_condition !== null,
        ];
    }

    public function remove(int $indice): void
    {
        unset($this->lines[$indice]);
        $this->lines = array_values($this->lines);
    }

    public function checkout(CheckoutCart $fechar): void
    {
        $this->resetErrorBag();
        $this->termUrls = [];
        // Quem decide se o carrinho tem aparelho com termo e o estoque, no servidor (as linhas vem do navegador).
        $ids = array_values(array_filter(array_column($this->lines, 'item'), fn (mixed $id): bool => Str::isUuid($id)));
        $comTermo = StockItem::query()->whereIn('public_id', $ids)->get()
            ->contains(fn (StockItem $i): bool => $i->kind === SaleKind::Device && DeviceType::orPhone($i->device_type?->value)->hasWarrantyTerm());
        if ($this->buyer === '' && $comTermo) {
            $this->addError('customer', 'O carrinho tem aparelho: escolha o cliente, que sai no termo de garantia.');

            return;
        }
        $fechamento = $fechar->handle($this->ator(), array_map(fn (array $l): array => ['item' => $l['item'], 'quantity' => $l['quantity'], 'price' => $l['price']], $this->lines), $this->cartMethod, $this->requestKey, $this->buyer, $this->paymentChoice());
        $this->termUrls = $fechamento->sales()->get()->filter(fn (StoreSale $v): bool => $v->hasWarrantyTerm())->map(fn (StoreSale $v): string => route('vendas.termo', ['sale' => $v->public_id]))->values()->all();
        $this->clearBuyer();
        $this->resetPayment();
        $this->lines = [];
        $this->requestKey = bin2hex(random_bytes(16));
        $this->cartFeedback = 'Venda registrada: '.$fechamento->items.' '.($fechamento->items === 1 ? 'item' : 'itens').', '.$fechamento->total->format().'.';
        $this->dispatch('venda-registrada');
    }

    public function render(): View
    {
        $soma = Money::zero();
        foreach ($this->lines as $l) {
            $preco = MoneyParser::tryParse($l['price']);
            $qtd = ctype_digit($l['quantity']) ? (int) $l['quantity'] : 0;
            $soma = $preco === null ? $soma : $soma->add($preco->multiply($qtd));
        }

        return view('livewire.finance.cart', [...$this->paymentPanel($this->ator(), $this->cartMethod, $soma, 'cart-pay', true, $this->buyer), 'total' => $soma, 'methods' => PaymentMethod::cases(), 'buyerOptions' => $this->buyerOptions($this->ator()), 'buyerId' => 'cart-buyer', 'storeHasLogo' => StoreLogo::exists($this->ator()->store_id)]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
