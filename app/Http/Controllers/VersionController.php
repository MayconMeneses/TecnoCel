<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Endpoint publico de versao (D-24, SECURITY_BASELINE 7a): devolve so o numero da versao em texto puro.
 * Fora do grupo web (sem sessao, sem cookie, sem contexto de loja); a versao vem de configuracao, nunca da requisicao.
 */
final class VersionController extends Controller
{
    public function __invoke(): Response
    {
        $versao = substr((string) preg_replace('/[^A-Za-z0-9._+-]/', '', (string) config('tecnocel.version')), 0, 64);

        return response($versao === '' ? 'dev' : $versao, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=30',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
