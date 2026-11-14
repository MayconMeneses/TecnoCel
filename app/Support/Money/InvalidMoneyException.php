<?php

namespace App\Support\Money;

use InvalidArgumentException;

/** Valor monetario invalido, ambiguo ou fora do intervalo de inteiros. */
final class InvalidMoneyException extends InvalidArgumentException
{
    public static function overflow(): self
    {
        return new self('Valor monetario fora do intervalo permitido.');
    }
}
