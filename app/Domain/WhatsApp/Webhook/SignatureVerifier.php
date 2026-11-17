<?php

namespace App\Domain\WhatsApp\Webhook;

/** Confere X-Hub-Signature-256 (HMAC-SHA256 do corpo bruto com o app secret), em tempo constante (SEC-030). */
final class SignatureVerifier
{
    /** @return ?string null quando a assinatura vale; senao o motivo (not_configured, missing, malformed, mismatch) */
    public function failure(string $rawBody, ?string $header): ?string
    {
        $secret = WebhookConfig::appSecret();
        if ($secret === null) {
            return 'not_configured';
        }
        if ($header === null || $header === '') {
            return 'missing';
        }
        if (preg_match('/^sha256=([0-9a-fA-F]{64})$/', $header, $m) !== 1) {
            return 'malformed';
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), strtolower($m[1])) ? null : 'mismatch';
    }
}
