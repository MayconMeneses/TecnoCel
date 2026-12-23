<?php

namespace App\Domain\ServiceOrders\Tracking;

use RuntimeException;

/**
 * Codigo do endereco de acompanhamento (D-99): numero da loja e do link, assinados pelo servidor (HMAC de 128 bits com
 * chave derivada da APP_KEY). A loja so e aceita depois de a assinatura conferir, entao ninguem escolhe a loja pela URL
 * nem adivinha o link de outra OS. Trocar a APP_KEY invalida os links antigos.
 */
final class TrackingToken
{
    public const PATTERN = '[A-Za-z0-9_-]{43}';

    private const CONTEXT = 'tecnocel:acompanhar-os:v1';

    private const PAYLOAD_BYTES = 16;

    public static function make(int $storeId, int $linkId): string
    {
        $dados = pack('JJ', $storeId, $linkId);

        return self::encode($dados.self::mac($dados));
    }

    /** @return ?array{storeId: int, linkId: int} null para qualquer codigo que este servidor nao assinou */
    public static function read(string $token): ?array
    {
        if (preg_match('/^'.self::PATTERN.'$/D', $token) !== 1) {
            return null;
        }
        $bytes = base64_decode(strtr($token, '-_', '+/'), true);
        // Um codigo tem uma escrita so: bits de sobra diferentes no ultimo caractere sao recusados.
        if ($bytes === false || self::encode($bytes) !== $token) {
            return null;
        }
        $dados = substr($bytes, 0, self::PAYLOAD_BYTES);
        if (! hash_equals(self::mac($dados), substr($bytes, self::PAYLOAD_BYTES))) {
            return null;
        }
        $ids = unpack('Jloja/Jlink', $dados);

        return $ids === false ? null : ['storeId' => (int) $ids['loja'], 'linkId' => (int) $ids['link']];
    }

    private static function mac(string $dados): string
    {
        $appKey = (string) config('app.key');
        if ($appKey === '') {
            throw new RuntimeException('APP_KEY ausente: o link de acompanhamento nao pode ser assinado.');
        }

        return substr(hash_hmac('sha256', $dados, hash_hmac('sha256', self::CONTEXT, $appKey, true), true), 0, 16);
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
