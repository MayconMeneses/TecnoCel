<?php

namespace App\Support\Tenancy;

use LogicException;

final class CrossStoreWriteException extends LogicException
{
    public static function outraLoja(): self
    {
        return new self('Gravacao com store_id diferente da loja do contexto foi recusada.');
    }

    public static function trocaDeLoja(): self
    {
        return new self('Alterar o store_id de um registro nao e permitido.');
    }
}
