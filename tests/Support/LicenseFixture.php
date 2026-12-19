<?php

namespace Tests\Support;

use App\Domain\Stores\ProvisionConnection;
use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\PlatformFixture as P;

/** Apoio dos testes de licenca e do resumo da mensalidade (D-84, D-86): loja ligada ao Master e resposta falsa dele. */
final class LicenseFixture
{
    public const MASTER = 'https://master.teste.local';

    /** URL do Master de teste, so https (o mesmo que o beforeEach dos dois arquivos aplica). */
    public static function configurar(): void
    {
        config(['tecnocel.master.url' => self::MASTER, 'tecnocel.master.allow_http' => false]);
    }

    /** @return array{0: int, 1: string} loja ligada e a chave dela */
    public static function lojaLigada(): array
    {
        $conn = ProvisionConnection::get();
        $nome = P::nomeUnico('Loja Licenca');
        $conn->table('stores')->insert(['name' => $nome]);
        $loja = (int) $conn->table('stores')->where('name', $nome)->value('id');
        $chave = 'rk_live_'.bin2hex(random_bytes(32));
        $conn->table('platform_store_links')->insert(['store_id' => $loja, 'client_id' => random_int(1_000_000, 900_000_000),
            'api_key_encrypted' => Crypt::encryptString($chave)]);

        return [$loja, $chave];
    }

    public static function licencaDa(int $loja): ?object
    {
        return ProvisionConnection::get()->table('store_licenses')->where('store_id', $loja)->first();
    }

    /** Resposta falsa do Master por chave: so a loja testada recebe $resposta; as outras, 200 padrao. O Http::fake acumula
     * (o primeiro que responde vence), entao ele e registrado uma vez por teste e a resposta da vez fica no conteiner. */
    public static function masterResponde(string $chave, Closure $resposta): void
    {
        $jaRegistrado = app()->bound('teste.master');
        app()->instance('teste.master', [$chave, $resposta]);
        if ($jaRegistrado) {
            return;
        }
        Http::fake(function (Request $req) {
            expect(DB::transactionLevel())->toBe(0)->and(ProvisionConnection::get()->transactionLevel())->toBe(0);
            [$chave, $resposta] = app('teste.master');

            return $req->hasHeader('Authorization', 'Bearer '.$chave) ? $resposta($req)
                : Http::response(['result' => ['data' => ['status' => 'active', 'features' => [], 'currentPeriodEnd' => null]]]);
        });
    }
}
