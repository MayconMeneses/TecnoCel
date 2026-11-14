<?php

namespace App\Support\Security;

/**
 * Impressao digital irreversivel (HMAC-SHA256 com a chave da aplicacao) de e-mail e IP para eventos de seguranca:
 * permite correlacionar tentativas sem gravar o e-mail nem o IP em claro (SECURITY_BASELINE secao 8; LGPD).
 * Saida so com letras minusculas: nunca casa com o filtro de sequencias de digitos de SecurityContext.
 */
final class Fingerprint
{
    public static function of(string $valor): string
    {
        $hex = substr(hash_hmac('sha256', mb_strtolower(trim($valor)), (string) config('app.key')), 0, 16);

        return strtr($hex, '0123456789', 'ghijklmnop');
    }
}
