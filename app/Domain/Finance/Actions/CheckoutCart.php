<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Credit\Actions\OpenCustomerDebt;
use App\Domain\Credit\CreditSplit;
use App\Domain\Devices\Actions\RememberDeviceModel;
use App\Domain\Finance\BuyerCustomer;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Card\PaymentDetails;
use App\Domain\Finance\Data\LooseSaleLine;
use App\Domain\Finance\Data\SaleDiscount;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreCheckout;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockLedger;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Fecha o carrinho (D-53, D-74): varios itens numa venda so, tudo ou nada. Linha do estoque (com "item") ou avulsa
 * (peca, acessorio ou aparelho digitado, regra de LooseSaleLine); o mesmo IMEI duas vezes no carrinho e recusado. Cada item vira uma linha de store_sales
 * com a baixa no estoque, como a venda de um item (D-50): tipo, nome, aparelho e custo vem do item, no servidor; o
 * preco e o cadastrado; so o item sem preco usa o digitado. O desconto (D-120) e da venda inteira, repartido entre as linhas. Os itens sao travados em ordem de id (duas vendas ao mesmo tempo nao se
 * travam uma a outra) e o saldo e conferido na confirmacao. A chave do carrinho e unica na loja: repetir o envio
 * devolve o mesmo fechamento, sem venda nem baixa duplicada.
 */
class CheckoutCart
{
    public const MAX_LINHAS = 100;

    public function __construct(private readonly StockLedger $livro) {}

    /** @param  list<array{item?: string, quantity: string, price: string, kind?: string, description?: string, cost?: string, device?: array<string, string>}>  $linhas */
    public function handle(User $ator, array $linhas, string $method, string $requestKey, string $customer = '', PaymentChoice $escolha = new PaymentChoice, SaleDiscount $desconto = new SaleDiscount): StoreCheckout
    {
        Gate::forUser($ator)->authorize('create', StoreSale::class);
        if (preg_match('/^[0-9a-f]{32}$/', $requestKey) !== 1) {
            throw ValidationException::withMessages(['cart' => 'Recarregue a página e monte o carrinho de novo.']);
        }
        $existente = StoreCheckout::query()->where('request_key', $requestKey)->first();
        if ($existente !== null) {
            return $existente;
        }
        [$pedido, $forma, $avulsos] = $this->validar($linhas, $method);
        if ($pedido !== []) {
            Gate::forUser($ator)->authorize('viewAny', StockItem::class);
        }
        $cliente = BuyerCustomer::resolve($customer);
        try {
            return DB::transaction(function () use ($ator, $pedido, $forma, $avulsos, $requestKey, $cliente, $escolha, $desconto): StoreCheckout {
                ksort($pedido);
                $itens = [];
                foreach (array_keys($pedido) as $id) {
                    $itens[$id] = $this->livro->lock($id);
                    if ($itens[$id]->archived_at !== null) {
                        throw ValidationException::withMessages(['cart' => "O item {$itens[$id]->name} foi arquivado."]);
                    }
                    $this->livro->assertAvailable($itens[$id], $pedido[$id]['qtd'], 'cart');
                }
                $cheios = [...array_map(fn (array $l): Money => $l['preco']->multiply($l['qtd']), array_values($pedido)),
                    ...array_map(fn (LooseSaleLine $l): Money => $l->unitPrice->multiply($l->quantity), $avulsos)];
                $soma = array_reduce($cheios, fn (Money $s, Money $v): Money => $s->add($v), Money::zero());
                $abatido = $desconto->resolve($soma, count($cheios));
                $partes = SaleDiscount::share($abatido, $cheios);
                $valores = array_map(fn (Money $v, Money $d): Money => $v->subtract($d), $cheios, $partes);
                $total = $soma->subtract($abatido);
                // D-72: o fiado fica no fechamento (uma divida para o carrinho); tudo fiado fica sem forma de pagamento.
                $divisao = CreditSplit::resolve($total, $escolha, $cliente);
                $forma = $divisao->paid->isZero() ? null : $forma;
                $fechamento = (new StoreCheckout)->forceFill([
                    'store_id' => $ator->store_id, 'request_key' => $requestKey, 'items' => count($valores), 'total' => $total, 'discount_amount' => $abatido,
                    'method' => $forma, 'credit_amount' => $divisao->credit, 'recorded_by_user_id' => $ator->id,
                    // D-67: detalhes do pagamento no fechamento (um pagamento so), sobre o valor pago agora.
                    ...($forma === null ? new PaymentDetails : PaymentDetails::resolve($forma, $divisao->paid, $escolha))->columns(),
                ]);
                $fechamento->save();
                // A parte fiada e repartida entre as linhas pelo valor de cada uma (a soma e exata, em centavos).
                $fiado = $divisao->hasCredit() ? $divisao->credit->allocate(array_map(fn (Money $v): int => $v->cents(), $valores)) : [];
                $n = 0;
                foreach (array_keys($pedido) as $id) {
                    $l = $pedido[$id];
                    $this->vender($ator, $itens[$id], $l['qtd'], $l['preco'], $forma, $fechamento->id, $cliente?->id, $fiado[$n] ?? Money::zero(), $partes[$n++]);
                }
                foreach ($avulsos as $l) {
                    $this->venderAvulso($ator, $l, $forma, $fechamento->id, $cliente?->id, $fiado[$n] ?? Money::zero(), $partes[$n++]);
                }
                if ($divisao->hasCredit() && $cliente !== null) {
                    $nomes = implode(', ', [...array_map(fn (int $id): string => $pedido[$id]['qtd'].' × '.$itens[$id]->name, array_keys($pedido)),
                        ...array_map(fn (LooseSaleLine $l): string => $l->quantity.' × '.$l->description, $avulsos)]);
                    app(OpenCustomerDebt::class)->handle($ator, $cliente, $divisao, $nomes, checkoutId: $fechamento->id);
                }

                return $fechamento->refresh();
            });
        } catch (UniqueConstraintViolationException $e) {
            // So a chave do carrinho repetida e o mesmo envio chegando duas vezes; outra restricao sobe como erro.
            if (! str_contains($e->getMessage(), 'store_checkouts_key_unique')) {
                throw $e;
            }

            return StoreCheckout::query()->where('request_key', $requestKey)->firstOrFail();
        }
    }

    private function vender(User $ator, StockItem $item, int $qtd, Money $preco, ?PaymentMethod $forma, int $fechamentoId, ?int $clienteId, Money $fiado, Money $desconto): void
    {
        $aparelho = $item->kind === SaleKind::Device ? [
            'device_type' => $item->device_type?->value, 'device_brand' => $item->device_brand, 'device_model' => $item->device_model, 'device_condition' => $item->device_condition?->value,
            'device_imei' => $item->device_imei, 'device_color' => $item->device_color, 'device_storage' => $item->device_storage,
        ] : [];
        $venda = (new StoreSale)->forceFill([
            'store_id' => $ator->store_id, 'kind' => $item->kind, 'description' => $item->name, 'quantity' => $qtd,
            'unit_price' => $preco, 'amount' => $preco->multiply($qtd)->subtract($desconto), 'discount_amount' => $desconto, 'unit_cost' => $item->unit_cost, 'cost_amount' => $item->unit_cost?->multiply($qtd),
            'method' => $forma, 'credit_amount' => $fiado, ...$aparelho, 'stock_item_id' => $item->id, 'checkout_id' => $fechamentoId, 'customer_id' => $clienteId,
            'sold_at' => Carbon::now(), 'recorded_by_user_id' => $ator->id,
        ]);
        $venda->save();
        $this->livro->record($item, MovementType::Sale, -$qtd, $ator, vendaId: $venda->id, campo: 'cart');
    }

    /** Linha avulsa (D-74): sem item do estoque e sem baixa; aparelho digitado leva os dados dele. */
    private function venderAvulso(User $ator, LooseSaleLine $l, ?PaymentMethod $forma, int $fechamentoId, ?int $clienteId, Money $fiado, Money $desconto): void
    {
        (new StoreSale)->forceFill([
            'store_id' => $ator->store_id, 'kind' => $l->kind, 'description' => $l->description, 'quantity' => $l->quantity,
            'unit_price' => $l->unitPrice, 'amount' => $l->unitPrice->multiply($l->quantity)->subtract($desconto), 'discount_amount' => $desconto, 'unit_cost' => $l->unitCost, 'cost_amount' => $l->unitCost?->multiply($l->quantity),
            'method' => $forma, 'credit_amount' => $fiado, ...($l->device?->columns() ?? []), 'stock_item_id' => null, 'checkout_id' => $fechamentoId, 'customer_id' => $clienteId,
            'sold_at' => Carbon::now(), 'recorded_by_user_id' => $ator->id,
        ])->save();
        if ($l->device !== null) {
            app(RememberDeviceModel::class)->handle($l->device->type, $l->device->brand, $l->device->model, $l->device->storage);
        }
    }

    /**
     * Junta linhas do mesmo item (somam a quantidade) e confere tudo antes de abrir a transacao.
     *
     * @param  list<array{item?: string, quantity: string, price: string, kind?: string, description?: string, cost?: string, device?: array<string, string>}>  $linhas
     * @return array{0: array<int, array{qtd: int, preco: Money}>, 1: PaymentMethod, 2: list<LooseSaleLine>}
     */
    private function validar(array $linhas, string $method): array
    {
        $forma = PaymentMethod::tryFrom($method);
        if ($linhas === [] || count($linhas) > self::MAX_LINHAS || $forma === null) {
            throw ValidationException::withMessages(['cart' => $forma === null ? 'Escolha a forma de pagamento.' : 'O carrinho precisa ter de 1 a 100 itens.']);
        }
        $pedido = [];
        $avulsos = [];
        $imeis = [];
        foreach ($linhas as $i => $l) {
            if (($l['item'] ?? '') === '') {
                $avulso = $this->avulso($l, $i);
                $avulsos[] = $avulso;
                $imeis[] = $avulso->device?->imei;

                continue;
            }
            $item = Str::isUuid($l['item']) ? StockItem::query()->where('public_id', $l['item'])->first() : null;
            $qtd = preg_match('/^\d{1,4}$/', trim($l['quantity'])) === 1 ? (int) trim($l['quantity']) : 0;
            $preco = MoneyParser::tryParse($l['price']);
            if ($item === null) {
                throw ValidationException::withMessages(['cart' => 'Um item do carrinho não está mais no estoque desta loja.']);
            }
            if ($qtd < 1 || $qtd > 1000 || ($item->kind === SaleKind::Device && $qtd !== 1)) {
                throw ValidationException::withMessages(["cartQuantity.{$i}" => $item->kind === SaleKind::Device ? 'Aparelho é vendido um por vez.' : 'Quantidade de 1 a 1000.']);
            }
            if ($preco === null || ! $preco->isPositive() || $preco->cents() > RecordStoreSale::MAX_UNIT_CENTS) {
                throw ValidationException::withMessages(["cartPrice.{$i}" => 'Informe o preço de R$ 0,01 a R$ 100.000,00.']);
            }
            // D-120: produto com preco cadastrado so sai por ele; vender por menos e pelo desconto, que fica registrado.
            if ($item->sale_price !== null && ! $item->sale_price->equals($preco)) {
                throw ValidationException::withMessages(["cartPrice.{$i}" => "O preço de {$item->name} no estoque é {$item->sale_price->format()}. Confira o total e finalize de novo; para vender por menos, use Dar desconto."]);
            }
            // O mesmo item em duas linhas soma a quantidade so com o mesmo preco: cada item vira uma venda com um preco.
            if (isset($pedido[$item->id]) && ! $pedido[$item->id]['preco']->equals($preco)) {
                throw ValidationException::withMessages(["cartPrice.{$i}" => "O item {$item->name} está em duas linhas com preços diferentes: deixe uma linha só."]);
            }
            if (! isset($pedido[$item->id])) {
                $imeis[] = $item->device_imei;
            }
            $qtdTotal = ($pedido[$item->id]['qtd'] ?? 0) + $qtd;
            $pedido[$item->id] = ['qtd' => $qtdTotal, 'preco' => $preco];
        }
        $imeis = array_values(array_filter($imeis, fn (?string $i): bool => $i !== null));
        $repetidos = array_diff_assoc($imeis, array_unique($imeis));
        if ($repetidos !== []) {
            throw ValidationException::withMessages(['cart' => 'O IMEI '.reset($repetidos).' está duas vezes no carrinho: deixe uma linha só.']);
        }

        return [$pedido, $forma, $avulsos];
    }

    /** @param  array{item?: string, quantity: string, price: string, kind?: string, description?: string, cost?: string, device?: array<string, string>}  $l */
    private function avulso(array $l, int $i): LooseSaleLine
    {
        try {
            return LooseSaleLine::fromInput($l['kind'] ?? '', $l['description'] ?? '', $l['quantity'], $l['price'], $l['cost'] ?? '', $l['device'] ?? [], $this->livro);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['cart' => 'Item '.($i + 1).' do carrinho: '.collect($e->errors())->flatten()->first()]);
        }
    }
}
