<?php

namespace App\Domain\Stores;

use App\Support\Tenancy\CurrentStore;
use App\Support\Tenancy\StoreContext;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Conexao dos comandos de plataforma (D-13): papel tecnocel_owner. A credencial so existe no servico
 * "platform" do compose; nos demais ambientes a conexao falha e o comando termina sem detalhes.
 */
final class PlatformConnection
{
    public const NAME = 'pgsql_owner';

    public static function get(): Connection
    {
        return DB::connection(self::NAME);
    }

    /** Contexto de loja na conexao do dono (a RLS forcada tambem vale para ele), para gravar o evento da loja. */
    public static function context(): StoreContext
    {
        return new StoreContext(new CurrentStore, self::get());
    }

    /** Carimbo com fuso, para colunas timestamptz gravadas pelo query builder. */
    public static function stamp(): string
    {
        return now()->format('Y-m-d H:i:sP');
    }
}
