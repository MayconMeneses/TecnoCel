<?php

namespace App\Domain\Stores;

use App\Support\Tenancy\CurrentStore;
use App\Support\Tenancy\StoreContext;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Conexao do cadastro de lojas pelo Master (fase 3, T-20): papel tecnocel_platform, sem BYPASSRLS. So alcanca as
 * tabelas do cadastro; o que e de loja passa pela RLS com o contexto local da transacao.
 */
final class ProvisionConnection
{
    public const NAME = 'pgsql_platform';

    public static function get(): Connection
    {
        return DB::connection(self::NAME);
    }

    public static function context(): StoreContext
    {
        return new StoreContext(new CurrentStore, self::get());
    }
}
