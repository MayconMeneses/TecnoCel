<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Enums\CostKind;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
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
 * Lanca um custo direto na OS (lote 3.1, FIN-003): categoria, descricao, quantidade e custo total da linha, em pt-BR.
 * Quem registrou e a data vem da sessao e do relogio do servidor (FINANCIAL_RULES secao 4, nao editavel). OS de outra
 * loja responde 404. Com item do estoque (D-100), a descricao e o nome do item, a categoria e Peca, o custo em branco vira
 * o custo cadastrado vezes a quantidade, e a peca sai do estoque na mesma transacao (sem saldo, nada e gravado). Sem restricao por status da OS: nenhuma fonte limita quando o custo pode ser lancado.
 */
class RecordServiceOrderCost
{
    /** Mesmo teto do preco unitario do orcamento (R$ 100.000,00). */
    public const MAX_AMOUNT_CENTS = 10000000;

    public function __construct(private readonly StockLedger $livro) {}

    /** @param  string  $stockItem  public_id do item do estoque; vazio = custo sem estoque */
    public function handle(User $ator, int $orderId, string $kind, string $description, string $quantity, string $amount, string $stockItem = ''): ServiceOrderCost
    {
        return DB::transaction(function () use ($ator, $orderId, $kind, $description, $quantity, $amount, $stockItem): ServiceOrderCost {
            $os = ServiceOrder::query()->findOrFail($orderId);
            Gate::forUser($ator)->authorize('create', [ServiceOrderCost::class, $os]);
            $item = $stockItem === '' ? null : $this->itemDoEstoque($ator, $stockItem);
            if ($item !== null) {
                [$kind, $description, $amount] = [CostKind::Part->value, $item->name, self::custoDoItem($item, $quantity, $amount)];
            }
            [$categoria, $descricao, $quantidade, $valor] = $this->validar($kind, $description, $quantity, $amount);

            $custo = (new ServiceOrderCost)->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'kind' => $categoria,
                'description' => $descricao,
                'quantity' => $quantidade,
                'amount' => $valor,
                'stock_item_id' => $item?->id,
                'incurred_at' => Carbon::now(),
                'recorded_by_user_id' => $ator->id,
            ]);
            $custo->save();
            if ($item !== null) {
                $this->livro->record($item, MovementType::OrderUse, -$quantidade, $ator, custoDaOsId: $custo->id);
            }

            return $custo->refresh();
        });
    }

    /** Peca ou acessorio ativo desta loja, travado ate o fim da transacao. Aparelho nao e peca de conserto. */
    private function itemDoEstoque(User $ator, string $publicId): StockItem
    {
        $id = Str::isUuid($publicId) ? StockItem::query()->where('public_id', $publicId)->value('id') : null;
        $item = is_int($id) ? $this->livro->lock($id) : null;
        if ($item === null || $item->archived_at !== null || $item->kind === SaleKind::Device || ! Gate::forUser($ator)->allows('view', $item)) {
            throw ValidationException::withMessages(['stockItem' => 'Escolha uma peça ou acessório do estoque desta loja.']);
        }

        return $item;
    }

    private static function custoDoItem(StockItem $item, string $quantity, string $amount): string
    {
        if (trim($amount) !== '' || $item->unit_cost === null || preg_match('/^\d{1,4}$/', trim($quantity)) !== 1) {
            return $amount;
        }

        return str_replace('.', ',', $item->unit_cost->multiply((int) trim($quantity))->toDecimalString());
    }

    /** @return array{0: CostKind, 1: string, 2: int, 3: Money} */
    private function validar(string $kind, string $description, string $quantity, string $amount): array
    {
        $erros = [];
        $categoria = CostKind::tryFrom($kind);
        if ($categoria === null) {
            $erros['kind'] = 'Escolha a categoria do custo.';
        }
        $descricao = trim((string) preg_replace('/\s+/u', ' ', $description));
        if (mb_strlen($descricao) < 2 || mb_strlen($descricao) > 200) {
            $erros['description'] = 'Descreva o custo com 2 a 200 caracteres.';
        }
        $quantidade = preg_match('/^\d{1,4}$/', trim($quantity)) === 1 ? (int) trim($quantity) : 0;
        if ($quantidade < 1 || $quantidade > 1000) {
            $erros['quantity'] = 'Informe a quantidade de 1 a 1000.';
        }
        $valor = MoneyParser::tryParse($amount);
        if ($valor === null || $valor->isNegative() || $valor->cents() > self::MAX_AMOUNT_CENTS) {
            $erros['amount'] = 'Informe o custo total de R$ 0,00 a R$ 100.000,00 (ex.: 150,00).';
        }
        if ($erros !== [] || $valor === null) {
            throw ValidationException::withMessages($erros);
        }

        return [$categoria, $descricao, $quantidade, $valor];
    }
}
