<?php

namespace App\Domain\Finance\Data;

use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Validation\ValidationException;

/**
 * Desconto da venda inteira (D-120), em reais ou em porcentagem, como foi digitado. A tela e a Action fazem a mesma
 * conta aqui; quem vale e a da Action. Cada item precisa ficar com pelo menos um centavo.
 */
final readonly class SaleDiscount
{
    public const AMOUNT = 'valor';

    public const PERCENT = 'porcentagem';

    public function __construct(public string $kind = self::AMOUNT, public string $value = '') {}

    /** Valor do desconto sobre a soma dos itens. */
    public function resolve(Money $soma, int $itens): Money
    {
        if (trim($this->value) === '') {
            return Money::zero();
        }
        $desconto = $this->kind === self::PERCENT ? $this->percent($soma) : MoneyParser::tryParse($this->value);
        if ($desconto === null || $desconto->isNegative()) {
            throw self::erro($this->kind === self::PERCENT ? 'Informe a porcentagem de 0 a 99,99.' : 'Informe o desconto em reais, por exemplo 40,00.');
        }
        if ($desconto->isPositive() && $desconto->greaterThan($soma->subtract(Money::ofCents($itens)))) {
            throw self::erro('O desconto precisa ser menor que o valor da venda.');
        }

        return $desconto;
    }

    /**
     * Reparte o desconto entre os itens pelo valor de cada um; a soma das partes e exata, em centavos.
     *
     * @param  list<Money>  $valores
     * @return list<Money>
     */
    public static function share(Money $desconto, array $valores): array
    {
        if (! $desconto->isPositive()) {
            return array_map(fn (): Money => Money::zero(), $valores);
        }

        // O peso e o valor menos um centavo: assim nenhum item chega a zero.
        return $desconto->allocate(array_map(fn (Money $v): int => $v->cents() - 1, $valores));
    }

    private function percent(Money $soma): ?Money
    {
        $texto = str_replace([' ', '%'], '', $this->value);

        return preg_match('/^(\d{1,2})(?:[.,](\d{1,2}))?$/', $texto, $m) === 1
            ? $soma->percentage(((int) $m[1]) * 100 + (int) str_pad($m[2] ?? '0', 2, '0')) : null;
    }

    private static function erro(string $mensagem): ValidationException
    {
        return ValidationException::withMessages(['discount' => $mensagem]);
    }
}
