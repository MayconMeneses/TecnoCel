<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Credit\Actions\OpenCustomerDebt;
use App\Domain\Credit\CreditSplit;
use App\Domain\Devices\Actions\RememberDeviceModel;
use App\Domain\Finance\BuyerCustomer;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Card\PaymentDetails;
use App\Domain\Finance\Data\LooseSaleLine;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockLedger;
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
        $erros = [];
        $forma = PaymentMethod::tryFrom($method);
        if ($forma === null) {
            $erros['method'] = 'Escolha a forma de pagamento.';
        }
        if ($doEstoque === null) {
            // Avulsa: a regra do item fica em LooseSaleLine (a mesma da linha avulsa do carrinho, D-74).
            $linha = LooseSaleLine::fromInput($kind, $description, $quantity, $unitPrice, $unitCost, $device, $this->livro, $erros);
            [$tipo, $descricao, $qtd, $preco, $custo, $aparelho] = [$linha->kind, $linha->description, $linha->quantity, $linha->unitPrice, $linha->unitCost, $linha->device];
        } else {
            [$tipo, $descricao, $aparelho] = [$doEstoque->kind, $doEstoque->name, null];
            $qtd = LooseSaleLine::quantity($tipo, $quantity, $erros);
            $preco = LooseSaleLine::price($unitPrice, $erros);
            $custo = LooseSaleLine::cost($unitCost, $erros) ?? $doEstoque->unit_cost;
        }
        if ($erros !== [] || $preco === null || $forma === null) {
            throw ValidationException::withMessages($erros);
        }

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
}
