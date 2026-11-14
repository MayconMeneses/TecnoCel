<?php

namespace Tests\Support;

use App\Domain\Stores\PlatformConnection;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Apoio dos testes de plataforma: conexao do dono (so existe no servico "platform") e leitura de eventos. */
final class PlatformFixture
{
    private static ?bool $dono = null;

    public static function donoDisponivel(): bool
    {
        if (self::$dono === null) {
            try {
                self::$dono = PlatformConnection::get()->selectOne('select current_user as u')->u === 'tecnocel_owner';
            } catch (Throwable) {
                self::$dono = false;
            }
        }

        return self::$dono;
    }

    public static function nomeUnico(string $prefixo = 'Loja Teste'): string
    {
        return $prefixo.' '.bin2hex(random_bytes(5));
    }

    /**
     * Le security_events por cima da RLS (inclui store_id nulo): dentro de uma transacao descartada o dono
     * desliga FORCE RLS, consulta e a transacao e revertida (DDL e transacional no PostgreSQL).
     *
     * @return list<object>
     */
    public static function eventos(Closure $filtro): array
    {
        $conn = PlatformConnection::get();
        $conn->beginTransaction();
        try {
            $conn->statement('ALTER TABLE security_events NO FORCE ROW LEVEL SECURITY');
            $todos = $conn->table('security_events')->orderBy('id')->get()->all();
        } finally {
            $conn->rollBack();
        }

        return array_values(array_filter($todos, $filtro));
    }

    /**
     * Eventos da app (loja atual) vistos pela conexao padrao, dentro do contexto da loja.
     *
     * @return list<object>
     */
    public static function eventosDaLoja(int $loja): array
    {
        return RlsFixture::em($loja, fn () => array_values(DB::table('security_events')->orderBy('id')->get()->all()));
    }
}
