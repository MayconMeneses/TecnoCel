<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Stock\Actions\FindStockItemByCode;
use App\Domain\Stock\Enums\DeviceCondition;
use App\Domain\Stock\Models\StockItem;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Vendas no balcao (D-42, D-50): peca, acessorio ou aparelho celular, avulsa ou do estoque (baixa automatica). O codigo
 * lido (digitado ou pelo leitor, que termina com Enter) so escolhe o item; preco, custo e saldo vem do servidor. Anular
 * so com sale.void e senha recente. A tela valida pela Action; os totais vem de SUM(numeric) no banco.
 */
#[Layout('layouts.app')]
#[Title('Vendas')]
final class Sales extends Component
{
    use SaleDeviceFields;

    public string $kind = 'accessory';

    public string $description = '';

    public string $quantity = '1';

    public string $unitPrice = '';

    public string $unitCost = '';

    public string $method = 'pix';

    /** public_id do item do estoque escolhido; vazio = venda avulsa. A Action confere a loja e o saldo. */
    public string $stockItem = '';

    public string $code = '';

    /** @var array<int, string> motivo da anulacao por id da venda */
    public array $voidReasons = [];

    public string $feedback = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', StoreSale::class);
    }

    public function record(RecordStoreSale $lancar): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $venda = $lancar->handle($this->ator(), $this->kind, $this->description, $this->quantity, $this->unitPrice, $this->unitCost, $this->method, $this->device(), $this->stockItem);
        $this->reset('description', 'unitPrice', 'unitCost', 'stockItem', 'code');
        $this->resetDevice();
        $this->quantity = '1';
        $this->feedback = 'Venda registrada: '.$venda->amount->format().'.';
    }

    /** Leitura do codigo: mesmo item de novo soma 1 na quantidade; outro item troca a escolha. */
    public function scan(FindStockItemByCode $achar): void
    {
        $this->resetErrorBag('code');
        $item = $achar->handle($this->ator(), $this->code);
        $this->code = '';
        if ($item === null || $item->archived_at !== null) {
            $this->addError('code', 'Código não encontrado no estoque. Confira o código ou cadastre o item na aba Estoque.');

            return;
        }
        if ($item->public_id === $this->stockItem && $item->kind !== SaleKind::Device) {
            $this->quantity = (string) (max(0, (int) $this->quantity) + 1);

            return;
        }
        $this->escolher($item);
    }

    public function updatedStockItem(): void
    {
        $item = $this->stockItem === '' ? null : StockItem::query()->where('public_id', $this->stockItem)->first();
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

        return view('livewire.finance.sales', [
            'sales' => $doMes()->orderByDesc('sold_at')->orderByDesc('id')->limit(200)->get(),
            'total' => Money::fromDecimalString(is_string($soma) ? $soma : '0.00'),
            'month' => $inicio,
            'kinds' => SaleKind::cases(),
            'conditions' => DeviceCondition::cases(),
            'methods' => PaymentMethod::cases(),
            'canVoid' => $this->ator()->hasPermission(Permission::SaleVoid),
            'usesStock' => $usaEstoque,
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
