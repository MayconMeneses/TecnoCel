<?php

namespace Tests\Support;

use App\Domain\Stores\ProvisionConnection;
use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/** Apoio do Modo Suporte (fase 4): loja ligada ao Master e um Master falso que responde por procedure. */
final class SupportFixture
{
    public const MASTER = 'https://master.teste.local';

    public const TOKEN = 'tokenDeSuporteSintetico_0123456789abcdef';

    /** @return array{store: int, client: int, key: string} */
    public static function loja(string $status = 'active'): array
    {
        $conn = ProvisionConnection::get();
        $nome = PlatformFixture::nomeUnico('Loja Suporte');
        $conn->table('stores')->insert(['name' => $nome, 'status' => $status, 'suspended_reason' => $status === 'suspended' ? 'teste' : null, 'suspended_at' => $status === 'suspended' ? now() : null]);
        $loja = (int) $conn->table('stores')->where('name', $nome)->value('id');
        $cliente = random_int(1_000_000, 900_000_000);
        $chave = 'rk_live_'.bin2hex(random_bytes(32));
        $conn->table('platform_store_links')->insert(['store_id' => $loja, 'client_id' => $cliente, 'api_key_encrypted' => Crypt::encryptString($chave)]);

        return ['store' => $loja, 'client' => $cliente, 'key' => $chave];
    }

    /** @return array<string, mixed> */
    public static function resgate(int $masterId = 77, string $email = 'Dono@Painel.Teste'): array
    {
        return ['supportSessionId' => $masterId, 'restaurantName' => 'x', 'platformAdminEmail' => $email,
            'expiresAt' => (int) (microtime(true) * 1000) + 3_600_000, 'mode' => 'leitura'];
    }

    /**
     * Master falso: $respostas[procedure] devolve a resposta (ou lanca). Confere que nenhuma chamada sai dentro de
     * transacao (AGENTS.md secao 7) e guarda as chamadas em $chamadas.
     *
     * @param  array<string, Closure(Request): mixed>  $respostas
     * @param  list<array{0: string, 1: array<string, mixed>, 2: string, 3: string}>  $chamadas
     */
    public static function master(array $respostas, array &$chamadas = []): void
    {
        config(['tecnocel.master.url' => self::MASTER, 'tecnocel.master.allow_http' => false]);
        Http::fake(function (Request $req) use ($respostas, &$chamadas) {
            expect(DB::transactionLevel())->toBe(0)->and(ProvisionConnection::get()->transactionLevel())->toBe(0);
            $procedure = substr($req->url(), strlen(self::MASTER.'/api/trpc/'));
            $chamadas[] = [$procedure, $req->data(), $req->header('Authorization')[0] ?? '', $req->body()];
            $resposta = isset($respostas[$procedure]) ? ($respostas[$procedure])($req) : Http::response(['error' => ['message' => 'x']], 404);

            return is_array($resposta) ? Http::response(['result' => ['data' => $resposta]]) : $resposta;
        });
    }
}
