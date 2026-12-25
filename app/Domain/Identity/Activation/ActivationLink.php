<?php

namespace App\Domain\Identity\Activation;

use App\Domain\Stores\ProvisionConnection;

/**
 * Codigo do link de ativacao (D-109): 32 bytes aleatorios, guardado so como hash, valido por 72 h e uma unica vez.
 * Usa a conexao da plataforma e roda dentro do contexto da loja aberto por quem chama.
 */
final class ActivationLink
{
    public const PATTERN = '[A-Za-z0-9_-]{43}';

    public const HOURS = 72;

    /** Cria o codigo e cancela os anteriores que ninguem usou: so o ultimo link enviado vale. */
    public static function issue(int $storeId, int $userId): string
    {
        self::revoke($storeId, $userId);
        $codigo = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        ProvisionConnection::get()->table('login_activations')->insert([
            'store_id' => $storeId, 'user_id' => $userId, 'token_hash' => self::hash($codigo),
            'expires_at' => now()->addHours(self::HOURS)->format('Y-m-d H:i:sP'),
        ]);

        return $codigo;
    }

    public static function revoke(int $storeId, int $userId): void
    {
        ProvisionConnection::get()->table('login_activations')
            ->where('store_id', $storeId)->where('user_id', $userId)->whereNull('used_at')->delete();
    }

    /** A pessoa ja criou a senha por um link: reenviar o cadastro nao pode trocar a senha dela. */
    public static function wasUsed(int $storeId, int $userId): bool
    {
        return ProvisionConnection::get()->table('login_activations')
            ->where('store_id', $storeId)->where('user_id', $userId)->whereNotNull('used_at')->exists();
    }

    public static function hash(string $codigo): string
    {
        return hash('sha256', $codigo);
    }
}
