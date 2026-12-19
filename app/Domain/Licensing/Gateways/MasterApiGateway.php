<?php

namespace App\Domain\Licensing\Gateways;

use App\Domain\Licensing\Data\LicenseFetch;
use App\Domain\Licensing\Data\MasterReply;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Unica saida HTTP para o Master (PLATFORM_API.md 2): GET sync.mySnapshot e as mutations do Modo Suporte, com a chave
 * da loja. URL so da configuracao (nunca da requisicao), 5 s de limite, sem redirecionamento. Nunca chamar dentro de transacao.
 * A resposta e conferida campo a campo; o que nao confere vira falha, sem guardar o conteudo.
 */
final class MasterApiGateway
{
    public function configured(): bool
    {
        return $this->base() !== null;
    }

    public function snapshot(string $apiKey): LicenseFetch
    {
        $base = $this->base();
        if ($base === null) {
            return LicenseFetch::failed('not_configured');
        }
        $limite = (int) config('tecnocel.master.timeout_seconds', 5);
        try {
            $resposta = Http::withToken($apiKey)->acceptJson()->timeout($limite)->connectTimeout($limite)
                ->withoutRedirecting()->get($base.'/api/trpc/sync.mySnapshot');
        } catch (Throwable) {
            return LicenseFetch::failed('network');
        }
        if ($resposta->status() === 401) {
            return LicenseFetch::failed('unauthorized');
        }
        if ($resposta->status() !== 200) {
            return LicenseFetch::failed('http_'.$resposta->status());
        }

        return $this->ler($resposta->json('result.data'));
    }

    /**
     * POST de uma mutation tRPC (corpo = JSON do input, sem transformer). Rede, endereco inseguro ou procedure fora do
     * formato voltam com status 0; o chamador decide, sempre falhando fechado.
     *
     * @param  array<string, mixed>  $input
     */
    public function mutation(string $apiKey, string $procedure, array $input): MasterReply
    {
        $base = $this->base();
        if ($base === null || preg_match('/^support\.[a-zA-Z]{1,30}$/', $procedure) !== 1) {
            return new MasterReply(0);
        }
        $limite = (int) config('tecnocel.master.timeout_seconds', 5);
        try {
            $resposta = Http::withToken($apiKey)->acceptJson()->asJson()->timeout($limite)->connectTimeout($limite)
                ->withoutRedirecting()->post($base.'/api/trpc/'.$procedure, $input);
        } catch (Throwable) {
            return new MasterReply(0);
        }
        $dados = $resposta->status() === 200 ? $resposta->json('result.data') : null;

        return new MasterReply($resposta->status(), is_array($dados) ? $dados : null);
    }

    private function ler(mixed $dados): LicenseFetch
    {
        if (! is_array($dados) || ! is_string($dados['status'] ?? null) || preg_match('/^[a-z_]{1,20}$/', $dados['status']) !== 1) {
            return LicenseFetch::failed('bad_response');
        }
        $recursos = $dados['features'] ?? null;
        if (! is_array($recursos) || count($recursos) > 200) {
            return LicenseFetch::failed('bad_response');
        }
        foreach ($recursos as $r) {
            if (! is_string($r) || preg_match('/^[A-Za-z0-9._-]{1,80}$/', $r) !== 1) {
                return LicenseFetch::failed('bad_response');
            }
        }
        $fim = $dados['currentPeriodEnd'] ?? null;
        if ($fim !== null && (! is_int($fim) || $fim < 0)) {
            return LicenseFetch::failed('bad_response');
        }

        return LicenseFetch::ok($dados['status'], array_values($recursos), $fim);
    }

    private function base(): ?string
    {
        $url = rtrim((string) config('tecnocel.master.url'), '/');
        // http so no teste local: fora de local e testing a chave rk_live_ nunca sai sem TLS, mesmo com a variavel ligada.
        $http = (bool) config('tecnocel.master.allow_http') && app()->environment(['local', 'testing']);
        $esquema = $http ? '#^https?://#' : '#^https://#';
        if (preg_match($esquema, $url) !== 1 || filter_var($url, FILTER_VALIDATE_URL) === false || str_contains($url, '@')) {
            return null;
        }

        return $url;
    }
}
