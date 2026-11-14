<?php

namespace App\Domain\Stores;

use RuntimeException;

final class StoreNotFoundException extends RuntimeException
{
    public static function make(): self
    {
        return new self('Loja nao encontrada.');
    }
}
