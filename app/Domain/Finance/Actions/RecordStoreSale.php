<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Lanca uma venda avulsa de peca ou acessorio no balcao (D-42), sem estoque e sem nota fiscal. O total e o custo total
 * saem do servidor (quantidade x preco), nunca da tela; o custo unitario e opcional e serve para o lucro. A data e a
 * hora do servidor (sem venda retroativa).
 */
class RecordStoreSale
{
    public const MAX_UNIT_CENTS = 10000000;   // R$ 100.000,00, mesmo teto do orcamento

    public function handle(User $ator, string $kind, string $description, string $quantity, string $unitPrice, string $unitCost, string $method): StoreSale
    {
        Gate::forUser($ator)->authorize('create', StoreSale::class);
        [$tipo, $descricao, $qtd, $preco, $custo, $forma] = $this->validar($kind, $description, $quantity, $unitPrice, $unitCost, $method);

        return DB::transaction(function () use ($ator, $tipo, $descricao, $qtd, $preco, $custo, $forma): StoreSale {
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
                'sold_at' => Carbon::now(),
                'recorded_by_user_id' => $ator->id,
            ]);
            $venda->save();

            return $venda->refresh();
        });
    }

    /** @return array{0: SaleKind, 1: string, 2: int, 3: Money, 4: ?Money, 5: PaymentMethod} */
    private function validar(string $kind, string $description, string $quantity, string $unitPrice, string $unitCost, string $method): array
    {
        $erros = [];
        $tipo = SaleKind::tryFrom($kind);
        if ($tipo === null) {
            $erros['kind'] = 'Escolha peça ou acessório.';
        }
        $descricao = trim((string) preg_replace('/\s+/u', ' ', $description));
        if (mb_strlen($descricao) < 2 || mb_strlen($descricao) > 200) {
            $erros['description'] = 'Descreva o item com 2 a 200 caracteres.';
        }
        $qtd = preg_match('/^\d{1,4}$/', trim($quantity)) === 1 ? (int) trim($quantity) : 0;
        if ($qtd < 1 || $qtd > 1000) {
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
        if ($erros !== [] || $preco === null || $forma === null) {
            throw ValidationException::withMessages($erros);
        }

        return [$tipo, $descricao, $qtd, $preco, $custo, $forma];
    }
}
