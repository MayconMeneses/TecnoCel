<?php

namespace App\Domain\Licensing\Gateways;

use App\Domain\Licensing\Data\BillingFetch;
use App\Domain\Licensing\Data\LicenseFetch;
use App\Domain\Licensing\Data\MasterReply;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Unica saida HTTP para o Master (PLATFORM_API.md 2): GET sync.mySnapshot e tecnocel.billingSummary e as mutations do
 * Modo Suporte, com a chave da loja. URL so da configuracao (nunca da requisicao), 5 s de limite, sem redirecionamento.
 * Nunca chamar dentro de transacao.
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
        $r = $this->get($apiKey, 'sync.mySnapshot');

        return is_string($r) ? LicenseFetch::failed($r) : $this->ler($r);
    }

    /** Resumo da mensalidade da loja (fase 5, D-86): situacao, bloqueio decidido pelo Master, valor e prazos. */
    public function billingSummary(string $apiKey): BillingFetch
    {
        $r = $this->get($apiKey, 'tecnocel.billingSummary');

        return is_string($r) ? BillingFetch::failed($r) : BillingFetch::read($r);
    }

    /** GET de uma query tRPC: o "result.data" ou o codigo curto da falha (string). */
    private function get(string $apiKey, string $procedure): mixed
    {
        $base = $this->base();
        if ($base === null) {
            return 'not_configured';
        }
        $limite = (int) config('tecnocel.master.timeout_seconds', 5);
        try {
            $resposta = Http::withToken($apiKey)->acceptJson()->timeout($limite)->connectTimeout($limite)
                ->withoutRedirecting()->get($base.'/api/trpc/'.$procedure);
        } catch (Throwable) {
            return 'network';
        }
        if ($resposta->status() === 401) {
            return 'unauthorized';
        }
        if ($resposta->status() !== 200) {
            return 'http_'.$resposta->status();
        }
        $dados = $resposta->json('result.data');

        // Um "result.data" texto nao e resposta valida de nenhuma das duas; vira bad_response para nao parecer falha.
        return is_string($dados) ? [] : $dados;
    }

    /**
     * POST de uma mutation tRPC (corpo = JSON do input, sem transformer): as do suporte e, na fase 5 (D-86), so o
     * billing.changePlan. Rede, endereco inseguro ou procedure fora da lista voltam com status 0; o chamador decide,
     * sempre falhando fechado.
     *
     * @param  array<string, mixed>  $input
     */
    public function mutation(string $apiKey, string $procedure, array $input): MasterReply
    {
        $base = $this->base();
        if ($base === null || (preg_match('/^support\.[a-zA-Z]{1,30}$/', $procedure) !== 1 && $procedure !== 'billing.changePlan')) {
            return new MasterReply(0);
        }
        $conexao = (int) config('tecnocel.master.timeout_seconds', 5);
        $limite = $procedure === 'billing.changePlan' ? (int) config('tecnocel.master.checkout_timeout_seconds', 20) : $conexao;
        try {
            $resposta = Http::withToken($apiKey)->acceptJson()->asJson()->timeout($limite)->connectTimeout($conexao)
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
