<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Enums\CostKind;
use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Lanca um custo direto na OS (lote 3.1, FIN-003): categoria, descricao, quantidade e custo total da linha, em pt-BR.
 * Quem registrou e a data vem da sessao e do relogio do servidor (FINANCIAL_RULES secao 4, nao editavel). OS de outra
 * loja responde 404. Sem restricao por status da OS: nenhuma fonte limita quando o custo pode ser lancado.
 */
class RecordServiceOrderCost
{
    /** Mesmo teto do preco unitario do orcamento (R$ 100.000,00). */
    public const MAX_AMOUNT_CENTS = 10000000;

    public function handle(User $ator, int $orderId, string $kind, string $description, string $quantity, string $amount): ServiceOrderCost
    {
        return DB::transaction(function () use ($ator, $orderId, $kind, $description, $quantity, $amount): ServiceOrderCost {
            $os = ServiceOrder::query()->findOrFail($orderId);
            Gate::forUser($ator)->authorize('create', [ServiceOrderCost::class, $os]);
            [$categoria, $descricao, $quantidade, $valor] = $this->validar($kind, $description, $quantity, $amount);

            $custo = (new ServiceOrderCost)->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'kind' => $categoria,
                'description' => $descricao,
                'quantity' => $quantidade,
                'amount' => $valor,
                'incurred_at' => Carbon::now(),
                'recorded_by_user_id' => $ator->id,
            ]);
            $custo->save();

            return $custo->refresh();
        });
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
