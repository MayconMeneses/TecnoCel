<?php

namespace App\Livewire\Finance;

use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Settings\StoreLogo;
use App\Domain\Stock\Enums\DeviceCondition;
use App\Domain\Stock\Models\StockItem;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Vendas no balcao (D-42, D-50): peca, acessorio ou aparelho celular, avulsa ou do estoque (baixa automatica). O codigo
 * lido vai para o carrinho (Cart, D-53); aqui fica a venda avulsa, a de aparelho e a escolha na lista. Anular
 * so com sale.void e senha recente. A tela valida pela Action; os totais vem de SUM(numeric) no banco.
 */
#[Layout('layouts.app')]
#[Title('Vendas')]
final class Sales extends Component
{
    use PicksBuyer;
    use SaleDeviceFields;
    use TakesPayment;

    public string $kind = 'accessory';

    public string $description = '';

    public string $quantity = '1';

    public string $unitPrice = '';

    public string $unitCost = '';

    public string $method = 'pix';

    /** public_id do item do estoque escolhido; vazio = venda avulsa. A Action confere a loja e o saldo. */
    public string $stockItem = '';

    /** @var array<int, string> motivo da anulacao por id da venda */
    public array $voidReasons = [];

    public string $feedback = '';

    /** Link do termo de garantia da ultima venda de aparelho (D-56). */
    public string $termUrl = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', StoreSale::class);
    }

    public function record(RecordStoreSale $lancar): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $this->termUrl = '';
        if ($this->buyer === '' && $this->vendaComTermo()) {
            $this->addError('customer', 'Escolha o cliente: ele sai no termo de garantia do aparelho.');

            return;
        }
        $venda = $lancar->handle($this->ator(), $this->kind, $this->description, $this->quantity, $this->unitPrice, $this->unitCost, $this->method, $this->device(), $this->stockItem, $this->buyer, $this->paymentChoice());
        $this->reset('description', 'unitPrice', 'unitCost', 'stockItem');
        $this->resetDevice();
        $this->quantity = '1';
        $this->feedback = 'Venda registrada: '.$venda->amount->format().'.'.($venda->credit_amount->isPositive() ? ' Ficou no fiado: '.$venda->credit_amount->format().'.' : '');
        if ($venda->hasWarrantyTerm()) {
            // D-56: venda de aparelho ja sai com o termo de garantia pronto para baixar.
            $this->termUrl = route('vendas.termo', ['sale' => $venda->public_id]);
        }
        $this->clearBuyer();
        $this->resetPayment();
    }

    /**
     * A venda vai ter termo de garantia (D-56): aparelho celular ou tablet (D-61), escolhido do estoque ou digitado.
     * So entao o cliente e obrigatorio, porque ele sai no termo.
     */
    private function vendaComTermo(): bool
    {
        if ($this->stockItem !== '') {
            $item = Str::isUuid($this->stockItem) ? StockItem::query()->where('public_id', $this->stockItem)->first() : null;

            return $item?->kind === SaleKind::Device && DeviceType::orPhone($item->device_type?->value)->hasWarrantyTerm();
        }

        return $this->kind === 'device' && $this->deviceTypeEnum()->hasWarrantyTerm();
    }

    /** O carrinho fechou uma venda: atualiza a lista e o total do mes. */
    #[On('venda-registrada')]
    public function vendaDoCarrinho(): void
    {
        $this->feedback = '';
    }

    public function updatedStockItem(): void
    {
        $item = ! Str::isUuid($this->stockItem) ? null : StockItem::query()->where('public_id', $this->stockItem)->first();
        if ($item !== null) {
            $this->escolher($item);
        }
    }

    public function updatedKind(): void
    {
        $this->stockItem = '';
    }

    public function void(int $saleId, VoidStoreEntry $anular): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        try {
            $anular->handle($this->ator(), StoreSale::class, $saleId, $this->voidReasons[$saleId] ?? '');
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('vendas.index'));
            $this->redirectRoute('password.confirm');

            return;
        }
        unset($this->voidReasons[$saleId]);
        $this->feedback = 'Venda anulada.';
    }

    public function render(): View
    {
        Gate::authorize('viewAny', StoreSale::class);
        $inicio = CarbonImmutable::now('America/Fortaleza')->startOfMonth();
        $doMes = fn () => StoreSale::query()->where('sold_at', '>=', $inicio->utc())->where('sold_at', '<', $inicio->addMonth()->utc());
        $soma = (clone $doMes())->whereNull('voided_at')->sum('amount');
        $usaEstoque = $this->ator()->hasPermission(Permission::StockView);

        $preco = MoneyParser::tryParse($this->unitPrice);
        $qtd = ctype_digit($this->quantity) ? (int) $this->quantity : 0;

        return view('livewire.finance.sales', [
            ...$this->paymentPanel($this->ator(), $this->method, $preco?->multiply(max($qtd, 0)), 'sale-pay', true, $this->buyer),
            'sales' => $doMes()->with('checkout')->orderByDesc('sold_at')->orderByDesc('id')->limit(200)->get(),
            'total' => Money::fromDecimalString(is_string($soma) ? $soma : '0.00'),
            'month' => $inicio,
            'kinds' => SaleKind::cases(),
            'conditions' => DeviceCondition::cases(),
            'picker' => $this->devicePicker(),
            'methods' => PaymentMethod::cases(),
            'canVoid' => $this->ator()->hasPermission(Permission::SaleVoid),
            'showFee' => $this->ator()->hasPermission(Permission::ReportView),
            'storeHasLogo' => StoreLogo::exists($this->ator()->store_id),
            'usesStock' => $usaEstoque,
            'buyerOptions' => $this->buyerOptions($this->ator()),
            'buyerId' => 'sale-buyer',
            'stockOptions' => $usaEstoque ? $this->opcoesDoEstoque() : collect(),
        ]);
    }

    /** @return Collection<int, StockItem> itens do tipo escolhido com saldo */
    private function opcoesDoEstoque(): Collection
    {
        return StockItem::query()->where('kind', $this->kind)->whereNull('archived_at')->withSum('movements', 'quantity_delta')
            ->orderBy('name')->limit(300)->get()->filter(fn (StockItem $i): bool => $i->balance() > 0)->values();
    }

    private function escolher(StockItem $item): void
    {
        $this->kind = $item->kind->value;
        $this->stockItem = $item->public_id;
        $this->quantity = '1';
        $this->unitPrice = $item->sale_price === null ? '' : str_replace('.', ',', $item->sale_price->toDecimalString());
        $this->unitCost = '';
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
