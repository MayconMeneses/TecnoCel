<?php

namespace App\Support\Tenancy;

use LogicException;

/** Contexto de loja ja definido (na aplicacao ou na conexao): sinal de vazamento entre requisicoes ou jobs. */
final class StoreContextAlreadySetException extends LogicException
{
    public static function naAplicacao(): self
    {
        return new self('Ja existe uma loja no contexto da aplicacao; contexto aninhado ou vazado foi recusado.');
    }

    public static function naConexao(): self
    {
        return new self('A conexao do banco ja traz app.store_id definido; possivel vazamento de contexto, operacao recusada.');
    }
}
