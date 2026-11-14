<?php

namespace App\Support\Tenancy;

use LogicException;

final class NoStoreContextException extends LogicException
{
    public static function semContexto(): self
    {
        return new self('Nao ha loja definida no contexto: a operacao foi recusada (falha fechada).');
    }

    public static function identificadorInvalido(): self
    {
        return new self('Identificador de loja invalido.');
    }
}
