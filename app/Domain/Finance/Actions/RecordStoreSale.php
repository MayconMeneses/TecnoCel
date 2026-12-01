<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Credit\Actions\OpenCustomerDebt;
use App\Domain\Credit\CreditSplit;
use App\Domain\Devices\Actions\RememberDeviceModel;
use App\Domain\Finance\BuyerCustomer;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Card\PaymentDetails;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Data\DeviceData;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockLedger;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lanca uma venda no balcao (D-42, D-50): peca, acessorio ou aparelho celular, sem nota fiscal. Do estoque: tipo, nome,
 * aparelho e custo vem do item (no servidor) e a baixa sai na mesma transacao, com o item travado, entao duas vendas da
 * ultima unidade nao passam. Avulsa: o aparelho leva marca, modelo e estado; IMEI de aparelho que esta no estoque e
 * recusado (deve sair do estoque). O total e o custo total saem do servidor; a data e a hora do servidor.
 */
class RecordStoreSale
{
    public const MAX_UNIT_CENTS = 10000000;   // R$ 100.000,00, mesmo teto do orcamento

    public function __construct(private readonly StockLedger $livro) {}

    /** @param  array{type?: string, brand?: string, model?: string, condition?: string, imei?: string, color?: string, storage?: string}  $device */
    public function handle(User $ator, string $kind, string $description, string $quantity, string $unitPrice, string $unitCost, string $method, array $device = [], string $stockItem = '', string $customer = '', PaymentChoice $pagamento = new PaymentChoice): StoreSale
    {
        Gate::forUser($ator)->authorize('create', StoreSale::class);
        $doEstoque = $stockItem === '' ? null : $this->itemDoEstoque($ator, $stockItem);
        $cliente = BuyerCustomer::resolve($customer);
        $tipo = $doEstoque->kind ?? SaleKind::tryFrom($kind);
        $aparelho = null;
        $erros = [];
        if ($doEstoque === null && $tipo === SaleKind::Device) {
            try {
                $aparelho = DeviceData::fromInput($device);
            } catch (ValidationException $e) {
                $erros = array_map(fn (array $m): string => $m[0], $e->errors());
            }
        }
        [$descricao, $qtd, $preco, $custo, $forma] = $this->validar($tipo, $doEstoque === null ? $description : $doEstoque->name, $quantity, $unitPrice, $unitCost, $method, $erros, $aparelho);
        $custo ??= $doEstoque?->unit_cost;

        // D-72: fiado divide o total em pago agora e fiado; tudo fiado fica sem forma de pagamento.
        $divisao = CreditSplit::resolve($preco->multiply($qtd), $pagamento, $cliente);
        $forma = $divisao->paid->isZero() ? null : $forma;

        return DB::transaction(function () use ($ator, $tipo, $descricao, $qtd, $preco, $custo, $forma, $aparelho, $doEstoque, $cliente, $pagamento, $divisao): StoreSale {
            // D-67: maquininha, parcelas, acrescimo, taxa e valor entregue recalculados aqui, sobre o valor pago agora.
            $detalhes = $forma === null ? new PaymentDetails : PaymentDetails::resolve($forma, $divisao->paid, $pagamento);
            $item = $doEstoque === null ? null : $this->livro->lock($doEstoque->id);
            $venda = (new StoreSale)->forceFill([
                'store_id' => $ator->store_id,
                'kind' => $tipo,
                'description' => $descricao,
                'quantity' => $qtd,
                'unit_price' => $preco,
                'amount' => $preco->multiply($qtd),
                'unit_cost' => $custo,
                'cost_amount' => $custo?->multiply($qtd),
                'method' => $forma,
                'credit_amount' => $divisao->credit,
                ...$detalhes->columns(),
                ...($aparelho?->columns() ?? $this->colunasDoItem($item)),
                'stock_item_id' => $item?->id,
                'customer_id' => $cliente?->id,
                'sold_at' => Carbon::now(),
                'recorded_by_user_id' => $ator->id,
            ]);
            if ($item !== null) {
                $this->livro->assertAvailable($item, $qtd);
            }
            $venda->save();
            if ($aparelho !== null) {
                app(RememberDeviceModel::class)->handle($aparelho->type, $aparelho->brand, $aparelho->model, $aparelho->storage);
            }
            if ($item !== null) {
                $this->livro->record($item, MovementType::Sale, -$qtd, $ator, vendaId: $venda->id);
            }
            if ($divisao->hasCredit() && $cliente !== null) {
                app(OpenCustomerDebt::class)->handle($ator, $cliente, $divisao, $qtd.' × '.$descricao, vendaId: $venda->id);
            }

            return $venda->refresh();
        });
    }

    private function itemDoEstoque(User $ator, string $publicId): StockItem
    {
        Gate::forUser($ator)->authorize('viewAny', StockItem::class);
        $item = Str::isUuid($publicId) ? StockItem::query()->where('public_id', $publicId)->first() : null;
        if ($item === null || $item->archived_at !== null) {
            throw ValidationException::withMessages(['stockItem' => 'Escolha um item do estoque desta loja.']);
        }

        return $item;
    }

    /** @return array<string, string|null> */
    private function colunasDoItem(?StockItem $item): array
    {
        if ($item?->kind !== SaleKind::Device) {
            return [];
        }

        return [
            'device_type' => $item->device_type?->value,
            'device_brand' => $item->device_brand,
            'device_model' => $item->device_model,
            'device_condition' => $item->device_condition?->value,
            'device_imei' => $item->device_imei,
            'device_color' => $item->device_color,
            'device_storage' => $item->device_storage,
        ];
    }

    /**
     * @param  array<string, string>  $erros
     * @return array{0: string, 1: int, 2: Money, 3: ?Money, 4: PaymentMethod}
     */
    private function validar(?SaleKind $tipo, string $description, string $quantity, string $unitPrice, string $unitCost, string $method, array $erros, ?DeviceData $aparelho): array
    {
        if ($tipo === null) {
            $erros['kind'] = 'Escolha peça, acessório ou aparelho celular.';
        }
        $descricao = $aparelho?->name() ?? trim((string) preg_replace('/\s+/u', ' ', $description));
        if ($tipo !== SaleKind::Device && (mb_strlen($descricao) < 2 || mb_strlen($descricao) > 200)) {
            $erros['description'] = 'Descreva o item com 2 a 200 caracteres.';
        }
        $qtd = preg_match('/^\d{1,4}$/', trim($quantity)) === 1 ? (int) trim($quantity) : 0;
        if ($tipo === SaleKind::Device && $qtd !== 1) {
            $erros['quantity'] = 'Aparelho é vendido um por vez (quantidade 1).';
        } elseif ($qtd < 1 || $qtd > 1000) {
            $erros['quantity'] = 'Informe a quantidade de 1 a 1000.';
        }
        $preco = MoneyParser::tryParse($unitPrice);
        if ($preco === null || ! $preco->isPositive() || $preco->cents() > self::MAX_UNIT_CENTS) {
            $erros['unitPrice'] = 'Informe o preço de venda de R$ 0,01 a R$ 100.000,00 (ex.: 49,90).';
        }
        $custo = null;
        if (trim($unitCost) !== '') {
            $custo = MoneyParser::tryParse($unitCost);
            if ($custo === null || $custo->isNegative() || $custo->cents() > self::MAX_UNIT_CENTS) {
                $erros['unitCost'] = 'Informe o custo de R$ 0,00 a R$ 100.000,00, ou deixe em branco.';
            }
        }
        $forma = PaymentMethod::tryFrom($method);
        if ($forma === null) {
            $erros['method'] = 'Escolha a forma de pagamento.';
        }
        $noEstoque = $aparelho?->imei === null ? null : StockItem::query()->where('device_imei', $aparelho->imei)->first();
        if ($noEstoque !== null && $this->livro->balance($noEstoque) > 0) {
            $erros['deviceImei'] = 'Este aparelho está no estoque: escolha-o em "Do estoque" para dar baixa.';
        }
        if ($erros !== [] || $preco === null || $forma === null) {
            throw ValidationException::withMessages($erros);
        }

        return [$descricao, $qtd, $preco, $custo, $forma];
    }
}
