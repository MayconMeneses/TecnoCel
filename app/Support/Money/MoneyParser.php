<?php

namespace App\Support\Money;

/**
 * Entrada pt-BR para Money. Aceita: "1234", "1234,5", "1234,56", "1.234,56", "0,5", "-10,00",
 * com prefixo "R$" opcional. Rejeita o ambiguo: "1.234" (milhar ou decimal?), "1,234.56" (en-US),
 * "1.23,4", mais de 2 casas, ",50", "12,", vazio, letras.
 */
final class MoneyParser
{
    private const PATTERN = '/^(-)?(?:(\d{1,3}(?:\.\d{3})+),(\d{1,2})|(\d+)(?:,(\d{1,2}))?)$/D';

    public static function parse(string $input): Money
    {
        $text = trim(preg_replace('/^(-?)\s*R\$\s*/', '$1', trim($input)) ?? '');
        if (preg_match(self::PATTERN, $text, $m) !== 1) {
            throw new InvalidMoneyException('Valor invalido. Use o formato 1.234,56.');
        }
        $negative = $m[1] === '-';
        if (($m[2] ?? '') !== '') {
            return Money::fromParts($negative, str_replace('.', '', $m[2]), $m[3]);
        }

        return Money::fromParts($negative, $m[4], $m[5] ?? '');
    }

    public static function tryParse(string $input): ?Money
    {
        try {
            return self::parse($input);
        } catch (InvalidMoneyException) {
            return null;
        }
    }
}
