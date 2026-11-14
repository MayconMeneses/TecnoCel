<?php

namespace App\Support\Money;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Cast Eloquent para colunas NUMERIC(14,2): le a string do banco por parsing de texto e grava string com 2 casas.
 *
 * @implements CastsAttributes<Money, mixed>
 */
final class MoneyCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Money
    {
        if ($value === null) {
            return null;
        }
        if (! is_string($value)) {
            throw new InvalidArgumentException("Coluna {$key} deve chegar como texto decimal, nunca como numero.");
        }

        return Money::fromDecimalString($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }
        if (! $value instanceof Money) {
            throw new InvalidArgumentException("Coluna {$key} so aceita Money.");
        }

        return $value->toDecimalString();
    }
}
