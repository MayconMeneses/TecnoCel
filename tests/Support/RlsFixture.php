<?php

namespace Tests\Support;

use App\Support\Tenancy\StoreContext;
use Closure;
use Illuminate\Support\Facades\DB;

/** Apoio dos testes de RLS: limpa a sonda e roda codigo dentro do contexto de uma loja. */
final class RlsFixture
{
    public const LOJA_A = 101;

    public const LOJA_B = 202;

    public static function reset(): void
    {
        DB::statement('TRUNCATE rls_probe_children, rls_probes');
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function em(int $loja, Closure $callback): mixed
    {
        return app(StoreContext::class)->run($loja, $callback);
    }

    /**
     * Duas linhas por loja.
     *
     * @return array{a: list<int>, b: list<int>}
     */
    public static function semear(): array
    {
        $ids = ['a' => [], 'b' => []];
        foreach (['a' => self::LOJA_A, 'b' => self::LOJA_B] as $chave => $loja) {
            self::em($loja, function () use (&$ids, $chave, $loja): void {
                foreach (["{$chave}1", "{$chave}2"] as $rotulo) {
                    $ids[$chave][] = (int) DB::table('rls_probes')->insertGetId(['store_id' => $loja, 'label' => $rotulo]);
                }
            });
        }

        return $ids;
    }

    /** Valor de app.store_id visto pela conexao agora (null/vazio = sem contexto). */
    public static function contextoDaConexao(): ?string
    {
        $valor = DB::selectOne("select nullif(current_setting('app.store_id', true), '') as v")->v;

        return $valor === null ? null : (string) $valor;
    }

    public static function total(): int
    {
        return (int) DB::selectOne('select count(*) as n from rls_probes')->n;
    }
}
