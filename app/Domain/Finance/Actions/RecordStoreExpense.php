<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Enums\ExpenseCategory;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Identity\Models\User;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Lanca uma despesa geral da loja (D-42): categoria, descricao, valor em pt-BR e o dia em que a despesa aconteceu
 * (fuso da loja; hoje ou antes, nunca no futuro). Quem registrou vem da sessao. Grava ao meio-dia local do dia
 * escolhido, para a despesa cair no mes certo.
 */
class RecordStoreExpense
{
    public const MAX_CENTS = 100000000;   // R$ 1.000.000,00

    public const TIMEZONE = 'America/Fortaleza';

    public function handle(User $ator, string $category, string $description, string $amount, string $day): StoreExpense
    {
        Gate::forUser($ator)->authorize('create', StoreExpense::class);
        [$categoria, $descricao, $valor, $quando] = $this->validar($category, $description, $amount, $day);

        return DB::transaction(function () use ($ator, $categoria, $descricao, $valor, $quando): StoreExpense {
            $despesa = (new StoreExpense)->forceFill([
                'store_id' => $ator->store_id,
                'category' => $categoria,
                'description' => $descricao,
                'amount' => $valor,
                'spent_at' => $quando,
                'recorded_by_user_id' => $ator->id,
            ]);
            $despesa->save();

            return $despesa->refresh();
        });
    }

    /** @return array{0: ExpenseCategory, 1: string, 2: Money, 3: CarbonImmutable} */
    private function validar(string $category, string $description, string $amount, string $day): array
    {
        $erros = [];
        $categoria = ExpenseCategory::tryFrom($category);
        if ($categoria === null) {
            $erros['category'] = 'Escolha a categoria da despesa.';
        }
        $descricao = trim((string) preg_replace('/\s+/u', ' ', $description));
        if (mb_strlen($descricao) < 2 || mb_strlen($descricao) > 200) {
            $erros['description'] = 'Descreva a despesa com 2 a 200 caracteres.';
        }
        $valor = MoneyParser::tryParse($amount);
        if ($valor === null || ! $valor->isPositive() || $valor->cents() > self::MAX_CENTS) {
            $erros['amount'] = 'Informe o valor de R$ 0,01 a R$ 1.000.000,00 (ex.: 1.200,00).';
        }
        $quando = preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) === 1 ? CarbonImmutable::createFromFormat('!Y-m-d', $day, self::TIMEZONE) : null;
        if (! $quando instanceof CarbonImmutable || $quando->format('Y-m-d') !== $day || $quando->year < 2000) {
            $erros['day'] = 'Informe o dia da despesa.';
        } elseif ($quando->isAfter(CarbonImmutable::now(self::TIMEZONE)->endOfDay())) {
            $erros['day'] = 'A despesa não pode ter data no futuro.';
        }
        if ($erros !== [] || $valor === null || ! $quando instanceof CarbonImmutable) {
            throw ValidationException::withMessages($erros);
        }

        return [$categoria, $descricao, $valor, $quando->setTime(12, 0)];
    }
}
