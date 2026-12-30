<?php

namespace App\Livewire\Finance;

use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Finance\Actions\CloseSale;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Settings\StoreLogo;
use App\Domain\Stock\Actions\FindStockItemByCode;
use App\Domain\Stock\Enums\DeviceCondition;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\SaleShelf;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Session;
use Livewire\Component;

/**
 * Carrinho da tela Vendas (D-53, D-74): toda venda passa por aqui. O codigo lido (leitor USB, camera ou digitado) poe
 * o item do estoque; o formulario (CartItemForm) poe o item da lista, o avulso ou o aparelho digitado. Nada sai do
 * estoque ate "Finalizar venda": a Action confere tudo no servidor e grava de uma vez, com um pagamento so. A chave do
 * carrinho evita venda dupla por duplo clique ou reenvio.
 * D-75: as linhas e a chave ficam na sessao do usuario, entao sair da tela, recarregar ou abrir outra aba nao apaga o
 * carrinho; ele so esvazia ao finalizar ou ao desistir. Com a chave na sessao, duas abas fecham a mesma venda uma vez so.
 */
final class Cart extends Component
{
    use AppliesDiscount;
    use CartItemForm;
    use PicksBuyer;
    use SellsFromShelf;
    use TakesPayment;

    /** @var list<string> links dos termos de garantia dos aparelhos da ultima venda (D-56) */
    public array $termUrls = [];

    public string $code = '';

    /** @var list<array{key: string, item: string, name: string, quantity: string, price: string, device: bool, kind?: string, description?: string, cost?: string, deviceData?: array<string, string>}> */
    #[Session(key: 'tecnocel.carrinho.linhas')]
    public array $lines = [];

    public string $cartMethod = 'pix';

    #[Locked]
    #[Session(key: 'tecnocel.carrinho.chave')]
    public string $requestKey = '';

    public string $cartFeedback = '';

    /** Linha vazia: as linhas vem do navegador e podem chegar sem alguma chave; o servidor confere tudo no fechamento. */
    private const LINHA = ['key' => '', 'item' => '', 'name' => '', 'quantity' => '', 'price' => '', 'device' => false];

    public function mount(): void
    {
        if (preg_match('/^[0-9a-f]{32}$/', $this->requestKey) !== 1) {
            $this->requestKey = bin2hex(random_bytes(16));
        }
    }

    public function scan(FindStockItemByCode $achar): void
    {
        $this->resetErrorBag();
        $this->cartFeedback = '';
        $lido = $this->code;
        $item = $achar->handle($this->ator(), $lido);
        $this->code = '';
        if ($item === null || $item->archived_at !== null) {
            if ($this->shelfFinds($lido)) {
                $this->code = $lido;

                return;
            }
            $this->addError('code', 'Código não encontrado no estoque. Confira o código ou cadastre o item na aba Estoque.');

            return;
        }
        $this->putStockLine($item, 1, $this->priceText($item));
    }

    public function remove(int $indice): void
    {
        unset($this->lines[$indice]);
        $this->lines = array_values($this->lines);
        if ($this->lines === []) {
            $this->clearDiscount();
        }
    }

    /** Desistir da venda (D-75): esvazia o carrinho, o cliente e o pagamento; nada foi gravado, entao nada a desfazer. */
    public function abandon(): void
    {
        $this->resetErrorBag();
        $this->termUrls = [];
        $this->clearBuyer();
        $this->resetPayment();
        $this->clearDiscount();
        $this->lines = [];
        $this->requestKey = bin2hex(random_bytes(16));
        $this->cartFeedback = 'Venda desistida: o carrinho foi esvaziado.';
    }

    public function checkout(CloseSale $fechar): void
    {
        $this->normalizeLines();
        $this->resetErrorBag();
        $this->termUrls = [];
        // Quem decide se o carrinho tem aparelho com termo e o servidor: o estoque e a linha avulsa (D-56, D-61).
        $ids = array_values(array_filter(array_column($this->lines, 'item'), fn (mixed $id): bool => Str::isUuid($id)));
        $comTermo = StockItem::query()->whereIn('public_id', $ids)->get()
            ->contains(fn (StockItem $i): bool => $i->kind === SaleKind::Device && DeviceType::orPhone($i->device_type?->value)->hasWarrantyTerm())
            || collect($this->lines)->contains(fn (array $l): bool => $this->looseLineHasTerm($l));
        if ($this->buyer === '' && $comTermo) {
            $this->addError('customer', 'O carrinho tem aparelho: escolha o cliente, que sai no termo de garantia.');

            return;
        }
        $linhas = array_map(fn (array $l): array => $l['item'] !== ''
            ? ['item' => $l['item'], 'quantity' => $l['quantity'], 'price' => $l['price']]
            : ['kind' => $l['kind'] ?? '', 'description' => $l['description'] ?? '', 'quantity' => $l['quantity'], 'price' => $l['price'], 'cost' => $l['cost'] ?? '', 'device' => $l['deviceData'] ?? []],
            $this->lines);
        $fechamento = $fechar->handle($this->ator(), $linhas, $this->cartMethod, $this->requestKey, $this->buyer, $this->paymentChoice(), $this->discount());
        $this->termUrls = $fechamento->sales()->get()->filter(fn (StoreSale $v): bool => $v->hasWarrantyTerm())->map(fn (StoreSale $v): string => route('vendas.termo', ['sale' => $v->public_id]))->values()->all();
        $this->clearBuyer();
        $this->resetPayment();
        $this->clearDiscount();
        $this->lines = [];
        $this->requestKey = bin2hex(random_bytes(16));
        $this->cartFeedback = 'Venda registrada: '.$fechamento->items.' '.($fechamento->items === 1 ? 'item' : 'itens').', '.$fechamento->total->format().'.'
            .($fechamento->discount_amount->isPositive() ? ' Desconto: '.$fechamento->discount_amount->format().'.' : '')
            .($fechamento->credit_amount->isPositive() ? ' Ficou no fiado: '.$fechamento->credit_amount->format().'.' : '');
        $this->dispatch('venda-registrada');
    }

    public function render(): View
    {
        $this->normalizeLines();
        $travados = $this->lockStockPrices();
        $soma = Money::zero();
        foreach ($this->lines as $l) {
            $preco = MoneyParser::tryParse($l['price']);
            $qtd = ctype_digit($l['quantity']) ? (int) $l['quantity'] : 0;
            $soma = $preco === null ? $soma : $soma->add($preco->multiply($qtd));
        }
        $abate = $this->discountPreview($soma);
        $total = $soma->subtract($abate['discount']);
        $ator = $this->ator();
        $usaEstoque = $ator->hasPermission(Permission::StockView);
        [$fotoEscolhida, $fotosDasLinhas] = $usaEstoque ? $this->stockPhotos() : [null, []];

        return view('livewire.finance.cart', [
            ...$this->paymentPanel($ator, $this->cartMethod, $total, 'cart-pay', true, $this->buyer),
            ...$abate, 'gross' => $soma, 'total' => $total, 'lockedPrices' => $travados, 'methods' => PaymentMethod::cases(), 'buyerOptions' => $this->buyerOptions($ator), 'buyerId' => 'cart-buyer',
            'storeHasLogo' => StoreLogo::exists($ator->store_id), 'usesStock' => $usaEstoque,
            'shelf' => $usaEstoque ? app(SaleShelf::class)->handle($this->shelfTab, $this->code) : null, 'inCart' => $this->inCart(),
            'chosenPhoto' => $fotoEscolhida, 'linePhotos' => $fotosDasLinhas,
            'kinds' => SaleKind::cases(), 'conditions' => DeviceCondition::cases(), 'picker' => $this->devicePicker(), 'stockOptions' => $this->stockOptions(), 'chosenItem' => $this->chosenStockItem(),
        ]);
    }

    /** Linha do estoque: ler ou escolher o mesmo item soma a quantidade (aparelho fica em 1). */
    private function putStockLine(StockItem $item, int $qtd, string $preco): void
    {
        foreach ($this->lines as $i => $l) {
            if ($l['item'] === $item->public_id) {
                if (! $l['device']) {
                    $this->lines[$i]['quantity'] = (string) (max(0, (int) $l['quantity']) + $qtd);
                }

                return;
            }
        }
        $this->lines[] = [
            'key' => $item->public_id,
            'item' => $item->public_id,
            'name' => $item->name.($item->device_imei ? ' · IMEI '.$item->device_imei : '').($item->device_condition instanceof DeviceCondition ? ' ('.$item->device_condition->label().')' : ''),
            'quantity' => (string) $qtd,
            'price' => $preco,
            'device' => $item->device_imei !== null || $item->device_condition !== null,
        ];
    }

    private function normalizeLines(): void
    {
        $this->lines = array_map(fn (array $l): array => [...self::LINHA, ...$l], $this->lines);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
