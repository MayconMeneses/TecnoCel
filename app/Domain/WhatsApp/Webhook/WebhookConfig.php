<?php

namespace App\Domain\WhatsApp\Webhook;

/**
 * Segredos do webhook (app secret e verify token) vindos so do ambiente. Vazio ou valor de modelo (CHANGE_ME_*)
 * conta como "nao configurado": o webhook falha fechado, nunca valida com segredo previsivel.
 */
final class WebhookConfig
{
    public static function appSecret(): ?string
    {
        return self::valid(config('whatsapp.webhook.app_secret'));
    }

    public static function verifyToken(): ?string
    {
        return self::valid(config('whatsapp.webhook.verify_token'));
    }

    public static function maxBodyBytes(): int
    {
        return max(1024, (int) config('whatsapp.webhook.max_body_bytes', 1048576));
    }

    private static function valid(mixed $valor): ?string
    {
        if (! is_string($valor) || trim($valor) === '' || str_starts_with($valor, 'CHANGE_ME')) {
            return null;
        }

        return $valor;
    }
}
